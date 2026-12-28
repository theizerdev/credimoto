<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Sucursal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppDistributionTest extends TestCase
{
    use RefreshDatabase;

    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'credimoto_apk_test_' . uniqid();
        mkdir($this->tempDir, 0777, true);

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

        config()->set('mobile_app.apk_directory', $this->tempDir);
        config()->set('mobile_app.apk_filename', 'credimoto-clientes.apk');
        config()->set('mobile_app.external_download_url', null);
        config()->set('mobile_app.latest_version', '1.2.0');
        config()->set('mobile_app.latest_version_code', 3);
        config()->set('mobile_app.min_supported_version_code', 2);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            array_map('unlink', glob($this->tempDir . DIRECTORY_SEPARATOR . '*') ?: []);
            @rmdir($this->tempDir);
        }

        parent::tearDown();
    }

    public function test_download_page_qr_and_redirect_work_without_auth(): void
    {
        $this->get('/app')
            ->assertOk()
            ->assertSee('Inversiones Danger 3000 C.A')
            ->assertSee('Cómo instalar en 3 pasos sencillos')
            ->assertSee('<svg', false);

        $this->get('/descargar')
            ->assertRedirect(route('app.download.page'))
            ->assertStatus(301);

        $this->get('/app/qr.svg')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->assertSee('<svg', false);
    }

    public function test_download_apk_returns_404_when_missing_and_streams_when_present(): void
    {
        $this->get('/app/descargar-apk')->assertNotFound();

        $fakeApkPath = $this->tempDir . DIRECTORY_SEPARATOR . 'credimoto-clientes.apk';
        file_put_contents($fakeApkPath, 'PK-FAKE-APK-CONTENT-12345');

        $response = $this->get('/app/descargar-apk');
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.android.package-archive');
    }

    public function test_app_version_api_reports_update_and_force_update_flags(): void
    {
        // When APK file does not exist yet, has_update must be false
        $this->getJson('/api/v1/cliente/app-version?platform=android&current_version=1.0.0&current_version_code=1')
            ->assertOk()
            ->assertJsonPath('data.apk_available', false)
            ->assertJsonPath('data.has_update', false)
            ->assertJsonPath('data.force_update', false);

        // Place APK file
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . 'credimoto-clientes.apk', str_repeat('A', 2048));

        // Up-to-date client (code 3 == latest 3)
        $this->getJson('/api/v1/cliente/app-version?platform=android&current_version=1.2.0&current_version_code=3')
            ->assertOk()
            ->assertJsonPath('data.apk_available', true)
            ->assertJsonPath('data.has_update', false)
            ->assertJsonPath('data.force_update', false);

        // Optional update (code 2 < latest 3, >= min 2)
        $this->getJson('/api/v1/cliente/app-version?platform=android&current_version=1.1.0&current_version_code=2')
            ->assertOk()
            ->assertJsonPath('data.has_update', true)
            ->assertJsonPath('data.force_update', false)
            ->assertJsonPath('data.latest_version', '1.2.0')
            ->assertJsonPath('data.latest_version_code', 3);

        // Mandatory update (code 1 < min 2)
        $this->getJson('/api/v1/cliente/app-version?platform=android&current_version=1.0.0&current_version_code=1')
            ->assertOk()
            ->assertJsonPath('data.has_update', true)
            ->assertJsonPath('data.force_update', true);
    }
}
