<?php

namespace Tests\Feature;

use App\Livewire\Admin\Inventario\Unidades\Create;
use App\Livewire\Admin\Inventario\Unidades\Edit;
use App\Livewire\Admin\Motos\Unidades\Create as CreateForMoto;
use App\Models\Empresa;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\MotoUnidadFoto;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MotoUnidadPhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_photos_can_be_uploaded_on_create_and_edit_and_removed_from_a_unit(): void
    {
        Storage::fake('public');

        $empresa = Empresa::create([
            'razon_social' => 'Empresa de prueba',
            'documento' => 'J123456789',
        ]);
        $sucursal = Sucursal::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sucursal de prueba',
        ]);
        $moto = Moto::create([
            'marca' => 'Bera',
            'modelo' => 'BR-150',
            'anio' => 2025,
            'color_principal' => 'Rojo',
            'precio_venta_base' => 1500,
            'costo_referencial' => 1200,
            'empresa_id' => $empresa->id,
        ]);

        $user = User::create([
            'name' => 'Usuario de prueba',
            'email' => 'fotos@example.com',
            'password' => Hash::make('password'),
            'empresa_id' => $empresa->id,
            'sucursal_id' => $sucursal->id,
        ]);
        $user->givePermissionTo(Permission::findOrCreate('edit moto unidades', 'web'));
        $this->actingAs($user);

        Livewire::test(Create::class)
            ->set('moto_id', $moto->id)
            ->set('empresa_id', $empresa->id)
            ->set('sucursal_id', $sucursal->id)
            ->set('color_especifico', 'Rojo')
            ->set('costo_compra', 1200)
            ->set('precio_venta', 1500)
            ->set('fecha_ingreso', '2026-12-08')
            ->set('fotos', [UploadedFile::fake()->image('frontal.jpg')])
            ->call('save')
            ->assertHasNoErrors();

        $unidad = MotoUnidad::query()->firstOrFail();
        $fotoOriginal = $unidad->fotos()->firstOrFail();
        Storage::disk('public')->assertExists($fotoOriginal->ruta);

        Livewire::test(Edit::class, ['unidad' => $unidad])
            ->assertSee('Arrastra tus fotos aquí')
            ->set('fotos', [UploadedFile::fake()->image('lateral.jpg')])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertCount(2, $unidad->fresh()->fotos);

        Livewire::test(Edit::class, ['unidad' => $unidad->fresh()])
            ->call('eliminarFoto', $fotoOriginal->id);

        $this->assertDatabaseMissing('moto_unidad_fotos', ['id' => $fotoOriginal->id]);
        Storage::disk('public')->assertMissing($fotoOriginal->ruta);
        $this->assertCount(1, $unidad->fresh()->fotos);

        Livewire::test(CreateForMoto::class, ['moto' => $moto])
            ->set('empresa_id', $empresa->id)
            ->set('sucursal_id', $sucursal->id)
            ->set('fotos', [UploadedFile::fake()->image('posterior.jpg')])
            ->call('save')
            ->assertHasNoErrors();

        $unidadPorModelo = MotoUnidad::query()->where('moto_id', $moto->id)->latest('id')->firstOrFail();
        $this->assertCount(1, $unidadPorModelo->fotos);
        Storage::disk('public')->assertExists($unidadPorModelo->fotos->first()->ruta);
    }

    public function test_unit_photo_urls_match_the_active_request_origin_in_unit_listings(): void
    {
        $empresa = Empresa::create([
            'razon_social' => 'Empresa URL de prueba',
            'documento' => 'J987654321',
        ]);
        $sucursal = Sucursal::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sucursal URL de prueba',
        ]);
        $moto = Moto::create([
            'marca' => 'Bera',
            'modelo' => 'SBR-150',
            'anio' => 2025,
            'color_principal' => 'Negro',
            'precio_venta_base' => 1500,
            'costo_referencial' => 1200,
            'empresa_id' => $empresa->id,
        ]);

        $unidad = MotoUnidad::create([
            'moto_id' => $moto->id,
            'vin' => 'VINURLTEST00001',
            'numero_motor' => 'MOTURL001',
            'numero_chasis' => 'CHSURL001',
            'color_especifico' => 'Negro',
            'kilometraje' => 0,
            'costo_compra' => 1200,
            'precio_venta' => 1500,
            'estado' => 'disponible',
            'condicion' => 'nuevo',
            'fecha_ingreso' => '2026-12-08',
            'empresa_id' => $empresa->id,
            'sucursal_id' => $sucursal->id,
        ]);

        $foto = MotoUnidadFoto::create([
            'moto_unidad_id' => $unidad->id,
            'ruta' => 'moto-unidades/ejemplo.png',
            'orden' => 0,
        ]);

        $user = User::create([
            'name' => 'Usuario Listado',
            'email' => 'listado-fotos@example.com',
            'password' => Hash::make('password'),
            'empresa_id' => $empresa->id,
            'sucursal_id' => $sucursal->id,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->givePermissionTo([
            Permission::findOrCreate('access moto unidades', 'web'),
            Permission::findOrCreate('access motos', 'web'),
        ]);
        $this->actingAs($user);

        $expectedUrl = 'http://127.0.0.1:8000/storage/' . $foto->ruta;

        $this->get('http://127.0.0.1:8000/admin/inventario/unidades')
            ->assertOk()
            ->assertSee($expectedUrl, false);

        $this->get('http://127.0.0.1:8000/admin/motos/' . $moto->id . '/unidades')
            ->assertOk()
            ->assertSee($expectedUrl, false);
    }
}
