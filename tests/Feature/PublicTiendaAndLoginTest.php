<?php

namespace Tests\Feature;

use App\Livewire\Tienda\Catalogo;
use App\Models\Empresa;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\Sucursal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PublicTiendaAndLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_route_renders_public_store_with_available_motorcycles(): void
    {
        $empresa = Empresa::create([
            'razon_social' => 'Inversiones Danger 3000 C.A.',
            'documento' => 'J-40158380-6',
            'status' => true,
        ]);

        $sucursal = Sucursal::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sede Caracas',
            'status' => true,
        ]);

        $moto = Moto::create([
            'empresa_id' => $empresa->id,
            'marca' => 'Bera',
            'modelo' => 'SBR 150',
            'anio' => 2026,
            'cilindrada' => '150cc',
            'tipo' => 'Paseo',
            'color_principal' => 'Rojo',
            'precio_compra_base' => 900,
            'precio_venta_base' => 1150,
            'activo' => true,
        ]);

        $unidad = MotoUnidad::create([
            'moto_id' => $moto->id,
            'empresa_id' => $empresa->id,
            'sucursal_id' => $sucursal->id,
            'vin' => 'VIN-TIENDA-0001',
            'color_especifico' => 'Rojo',
            'condicion' => 'nuevo',
            'costo_compra' => 950,
            'precio_venta' => 1200,
            'fecha_ingreso' => now()->toDateString(),
            'estado' => 'disponible',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Bera')
            ->assertSee('SBR 150')
            ->assertSee('Iniciar sesión');

        Livewire::test(Catalogo::class)
            ->call('openDetalle', $unidad->id)
            ->assertSet('selectedUnidadId', $unidad->id)
            ->assertSee('Simula tu Financiamiento');
    }

    public function test_redesigned_login_page_loads_cleanly_with_store_link(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertSee('Volver a la Tienda')
            ->assertDontSee('btn-text-facebook');
    }
}
