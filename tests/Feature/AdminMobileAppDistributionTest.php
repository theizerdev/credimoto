<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class AdminMobileAppDistributionTest extends TestCase
{
    use RefreshDatabase;

    private string $tempDir;
    private string $metadataPath;
    private User $superAdmin;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'credimoto_admin_apk_test_' . uniqid();
        mkdir($this->tempDir, 0777, true);
        $this->metadataPath = $this->tempDir . DIRECTORY_SEPARATOR . 'release.json';

        config()->set('mobile_app.apk_directory', $this->tempDir . DIRECTORY_SEPARATOR . 'downloads');
        config()->set('mobile_app.apk_filename', 'credimoto-clientes.apk');
        config()->set('mobile_app.external_download_url', null);
        config()->set('mobile_app.metadata_path', $this->metadataPath);
        config()->set('mobile_app.latest_version', '1.0.0');
        config()->set('mobile_app.latest_version_code', 1);
        config()->set('mobile_app.min_supported_version_code', 1);

        $empresa = Empresa::create([
            'razon_social' => 'Inversiones Danger 3000 C.A',
            'documento' => 'J123456789',
            'telefono' => '04121234567',
            'email' => 'soporte@danger.test',
            'status' => true,
        ]);

        Sucursal::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sede Principal',
            'telefono' => '02121234567',
            'direccion' => 'Av. Principal #10',
        ]);

        $superAdminRole = Role::firstOrCreate(['name' => 'Super Administrador', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create([
            'empresa_id' => $empresa->id,
            'email_verified_at' => now(),
        ]);
        $this->superAdmin->assignRole($superAdminRole);

        $this->admin = User::factory()->create([
            'empresa_id' => $empresa->id,
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole($adminRole);
    }

    protected function tearDown(): void
    {
        $this->deleteDir($this->tempDir);
        parent::tearDown();
    }

    private function deleteDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            is_dir($path) ? $this->deleteDir($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    private function createFakeValidApkBytes(bool $includeManifest = true): string
    {
        $zipPath = $this->tempDir . DIRECTORY_SEPARATOR . 'sample_' . uniqid() . '.apk';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        if ($includeManifest) {
            $zip->addFromString('AndroidManifest.xml', '<?xml version="1.0" encoding="utf-8"?><manifest package="com.credimoto.clientes"/>');
        }
        $zip->addFromString('classes.dex', str_repeat('D', 1024));
        $zip->close();

        $bytes = file_get_contents($zipPath);
        @unlink($zipPath);

        $this->assertNotFalse($bytes);

        return $bytes;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/app-movil')->assertRedirect('/login');
    }

    public function test_non_super_admin_receives_403_and_does_not_see_menu_item(): void
    {
        $this->actingAs($this->admin)->get('/admin/app-movil')->assertForbidden();

        $this->actingAs($this->admin)->post('/admin/app-movil/settings', [
            'name' => 'CrediMoto Test',
            'latest_version' => '2.0.0',
            'latest_version_code' => 2,
            'min_supported_version_code' => 1,
        ])->assertForbidden();

        $this->actingAs($this->admin)->postJson('/admin/app-movil/upload-chunk', [
            'upload_id' => 'test-upload-id-12345678',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'original_name' => 'app.apk',
            'chunk' => UploadedFile::fake()->createWithContent('chunk.bin', 'test'),
        ])->assertForbidden();

        $this->actingAs($this->admin)->delete('/admin/app-movil/apk')->assertForbidden();

        $menuHtml = view('components.partials.menu')->render();
        $this->assertStringNotContainsString('App Móvil (APK)', $menuHtml);
    }

    public function test_super_admin_sees_menu_item_and_admin_page(): void
    {
        $this->actingAs($this->superAdmin)
            ->get('/admin/app-movil')
            ->assertOk()
            ->assertSee('Distribución App Android (APK)')
            ->assertSee('Solo Super Administrador')
            ->assertSee('App Móvil (APK)')
            ->assertSee('<svg', false);
    }

    public function test_super_admin_updates_settings_reflected_publicly(): void
    {
        $this->actingAs($this->superAdmin)
            ->post('/admin/app-movil/settings', [
                'name' => 'CrediMoto Oficial',
                'latest_version' => '2.1.0',
                'latest_version_code' => 5,
                'min_supported_version_code' => 3,
                'release_notes' => 'Mejoras de rendimiento y nuevo módulo.',
                'external_download_url' => '',
            ])
            ->assertRedirect(route('admin.mobile-app.index'))
            ->assertSessionHas('success');

        $this->assertFileExists($this->metadataPath);

        $this->get('/app')
            ->assertOk()
            ->assertSee('CrediMoto Oficial')
            ->assertSee('2.1.0');

        $this->getJson('/api/v1/cliente/app-version?platform=android&current_version_code=2')
            ->assertOk()
            ->assertJsonPath('data.latest_version', '2.1.0')
            ->assertJsonPath('data.latest_version_code', 5)
            ->assertJsonPath('data.min_supported_version_code', 3)
            ->assertJsonPath('data.release_notes', 'Mejoras de rendimiento y nuevo módulo.');
    }

    public function test_chunked_valid_apk_upload_publishes_and_delete_removes_it(): void
    {
        // Configure versionCode 2 first
        $this->actingAs($this->superAdmin)->post('/admin/app-movil/settings', [
            'name' => 'CrediMoto Clientes',
            'latest_version' => '1.1.0',
            'latest_version_code' => 2,
            'min_supported_version_code' => 1,
            'release_notes' => 'Actualización de prueba.',
        ])->assertRedirect();

        $apkBytes = $this->createFakeValidApkBytes(true);
        $mid = intdiv(strlen($apkBytes), 2);
        $part0 = substr($apkBytes, 0, $mid);
        $part1 = substr($apkBytes, $mid);
        $uploadId = 'upload-valid-apk-0001';

        $this->actingAs($this->superAdmin)->postJson('/admin/app-movil/upload-chunk', [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'total_chunks' => 2,
            'original_name' => 'credimoto-v1.1.0.apk',
            'chunk' => UploadedFile::fake()->createWithContent('part0.bin', $part0),
        ])->assertOk()->assertJsonPath('status', 'chunk_received');

        $this->actingAs($this->superAdmin)->postJson('/admin/app-movil/upload-chunk', [
            'upload_id' => $uploadId,
            'chunk_index' => 1,
            'total_chunks' => 2,
            'original_name' => 'credimoto-v1.1.0.apk',
            'chunk' => UploadedFile::fake()->createWithContent('part1.bin', $part1),
        ])->assertOk()
          ->assertJsonPath('status', 'completed')
          ->assertJsonPath('meta.local_exists', true);

        // Public endpoints reflect published APK
        $this->get('/app/descargar-apk')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.android.package-archive');

        $this->getJson('/api/v1/cliente/app-version?platform=android&current_version_code=1')
            ->assertOk()
            ->assertJsonPath('data.apk_available', true)
            ->assertJsonPath('data.has_update', true)
            ->assertJsonPath('data.force_update', false);

        // Delete APK removes it cleanly
        $this->actingAs($this->superAdmin)
            ->delete('/admin/app-movil/apk')
            ->assertRedirect(route('admin.mobile-app.index'))
            ->assertSessionHas('success');

        $this->get('/app/descargar-apk')->assertNotFound();
    }

    public function test_invalid_apk_uploads_are_rejected_with_422(): void
    {
        // 1. Not a ZIP at all
        $this->actingAs($this->superAdmin)->postJson('/admin/app-movil/upload-chunk', [
            'upload_id' => 'upload-invalid-bytes-01',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'original_name' => 'fake.apk',
            'chunk' => UploadedFile::fake()->createWithContent('chunk.bin', 'NOT-A-ZIP-FILE-CONTENT'),
        ])->assertStatus(422);

        // 2. Valid ZIP but missing AndroidManifest.xml
        $zipWithoutManifest = $this->createFakeValidApkBytes(false);
        $this->actingAs($this->superAdmin)->postJson('/admin/app-movil/upload-chunk', [
            'upload_id' => 'upload-invalid-zip-0002',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'original_name' => 'missing-manifest.apk',
            'chunk' => UploadedFile::fake()->createWithContent('chunk.bin', $zipWithoutManifest),
        ])->assertStatus(422);

        $this->get('/app/descargar-apk')->assertNotFound();
    }
}
