<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Empresa;
use App\Models\Estado;
use App\Models\ExchangeRate;
use App\Models\InventoryMovement;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\MotoUnidadFoto;
use App\Models\Notification;
use App\Models\PlanPago;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClienteEcommerceApiTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;
    private Sucursal $sucursal;
    private MotoUnidad $unidadDisponible;
    private MotoUnidad $unidadSegunda;
    private MotoUnidad $unidadVendida;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->empresa = Empresa::create([
            'razon_social' => 'Inversiones Danger 3000 C.A',
            'documento' => 'J123456789',
            'telefono' => '04121234567',
            'email' => 'empresa@danger.test',
            'status' => true,
        ]);

        $this->sucursal = Sucursal::create([
            'empresa_id' => $this->empresa->id,
            'nombre' => 'Sede Principal',
            'telefono' => '02121234567',
            'direccion' => 'Av. Principal #10',
            'status' => true,
        ]);

        ExchangeRate::create([
            'date' => now()->toDateString(),
            'usd_rate' => 50.0000,
            'eur_rate' => 54.0000,
            'source' => 'bcv',
            'fetch_time' => now()->format('H:i:s'),
        ]);

        $moto1 = Moto::create([
            'marca' => 'Bera',
            'modelo' => 'SBR-150',
            'anio' => 2026,
            'color_principal' => 'Rojo',
            'cilindrada' => '150cc',
            'tipo' => 'Paseo',
            'precio_venta_base' => 1500,
            'costo_referencial' => 1200,
            'activo' => true,
            'empresa_id' => $this->empresa->id,
        ]);

        $moto2 = Moto::create([
            'marca' => 'Empire Keeway',
            'modelo' => 'Horse 150',
            'anio' => 2026,
            'color_principal' => 'Azul',
            'cilindrada' => '150cc',
            'tipo' => 'Trabajo',
            'precio_venta_base' => 1400,
            'costo_referencial' => 1100,
            'activo' => true,
            'empresa_id' => $this->empresa->id,
        ]);

        $this->unidadDisponible = MotoUnidad::create([
            'moto_id' => $moto1->id,
            'vin' => 'VIN-CAT-001',
            'numero_motor' => 'MOT-CAT-001',
            'numero_chasis' => 'CHS-CAT-001',
            'color_especifico' => 'Rojo',
            'kilometraje' => 0,
            'costo_compra' => 1200,
            'precio_venta' => 1500,
            'estado' => 'disponible',
            'condicion' => 'nuevo',
            'fecha_ingreso' => now()->toDateString(),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);

        MotoUnidadFoto::create([
            'moto_unidad_id' => $this->unidadDisponible->id,
            'ruta' => 'moto-unidades/sbr-150.jpg',
            'orden' => 0,
        ]);

        $this->unidadSegunda = MotoUnidad::create([
            'moto_id' => $moto2->id,
            'vin' => 'VIN-CAT-002',
            'numero_motor' => 'MOT-CAT-002',
            'numero_chasis' => 'CHS-CAT-002',
            'color_especifico' => 'Azul',
            'kilometraje' => 0,
            'costo_compra' => 1100,
            'precio_venta' => 1400,
            'estado' => 'disponible',
            'condicion' => 'nuevo',
            'fecha_ingreso' => now()->toDateString(),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);

        $this->unidadVendida = MotoUnidad::create([
            'moto_id' => $moto1->id,
            'vin' => 'VIN-CAT-003',
            'numero_motor' => 'MOT-CAT-003',
            'numero_chasis' => 'CHS-CAT-003',
            'color_especifico' => 'Negro',
            'kilometraje' => 10,
            'costo_compra' => 1200,
            'precio_venta' => 1500,
            'estado' => 'vendido',
            'condicion' => 'nuevo',
            'fecha_ingreso' => now()->toDateString(),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);
    }

    public function test_guest_can_browse_search_filter_and_view_available_catalog(): void
    {
        $list = $this->getJson('/api/v1/cliente/catalogo')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('tasa_bcv.usd_rate', 50);

        $ids = collect($list->json('data'))->pluck('id')->all();
        $this->assertContains($this->unidadDisponible->id, $ids);
        $this->assertContains($this->unidadSegunda->id, $ids);
        $this->assertNotContains($this->unidadVendida->id, $ids);

        $this->getJson('/api/v1/cliente/catalogo?q=SBR')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->unidadDisponible->id)
            ->assertJsonPath('data.0.precio_venta_bs', 75000);

        $this->getJson('/api/v1/cliente/catalogo?marca=Empire+Keeway&sort=precio_asc')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->unidadSegunda->id);

        $this->getJson('/api/v1/cliente/catalogo/' . $this->unidadDisponible->id)
            ->assertOk()
            ->assertJsonPath('data.id', $this->unidadDisponible->id)
            ->assertJsonCount(1, 'data.fotos');

        $this->getJson('/api/v1/cliente/catalogo/' . $this->unidadVendida->id)
            ->assertStatus(404);
    }

    public function test_guest_can_simulate_financing_schedule(): void
    {
        $resp = $this->postJson('/api/v1/cliente/catalogo/simular', [
            'moto_unidad_id' => $this->unidadDisponible->id,
            'cuota_inicial' => 500,
            'plazo_semanas' => 20,
            'frecuencia_pago' => 'semanal',
            'fecha_inicio' => now()->toDateString(),
        ]);

        $resp->assertOk()
            ->assertJsonPath('data.precio_venta_final', 1500)
            ->assertJsonPath('data.cuota_inicial', 500)
            ->assertJsonPath('data.monto_financiado', 1000)
            ->assertJsonPath('data.num_cuotas', 20)
            ->assertJsonPath('data.cuota_estimada_usd', 50)
            ->assertJsonPath('data.cuota_estimada_bs', 2500);

        // 1 initial row (#0) + 20 weekly installments (#1..20)
        $this->assertCount(21, $resp->json('data.plan_proyectado'));
    }

    public function test_client_can_self_register_and_contract_available_unit_atomically(): void
    {
        $araguaId = Estado::where('codigo', 'VE-D')->value('id');

        $registerResp = $this->postJson('/api/v1/cliente/auth/register', [
            'nombre' => 'Andrea',
            'apellido' => 'Silva',
            'tipo_documento' => 'CI',
            'documento' => '26111222',
            'telefono' => '04125556677',
            'email' => 'andrea@example.com',
            'estado_id' => $araguaId,
            'direccion' => 'Maracay',
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
            'device_name' => 'Samsung A54',
        ]);

        $registerResp->assertStatus(201)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.must_change_password', false)
            ->assertJsonPath('data.cliente.documento', '26111222');

        $token = $registerResp->json('data.token');
        $user = User::where('email', 'andrea@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('Cliente'));
        $this->assertFalse($user->must_change_password);

        // Duplicate document rejected
        $this->postJson('/api/v1/cliente/auth/register', [
            'nombre' => 'Otra',
            'apellido' => 'Persona',
            'documento' => '26111222',
            'telefono' => '04125550000',
            'email' => 'otra@example.com',
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
        ])->assertStatus(422);

        // Client (Aragua = interior plan: 0% inicial, 24 quincenales / 48 semanas) creates a contract
        $contractResp = $this->withToken($token)->postJson('/api/v1/cliente/contracts', [
            'moto_unidad_id' => $this->unidadDisponible->id,
            'cuota_inicial' => 0,
            'plazo_semanas' => 48,
            'frecuencia_pago' => 'quincenal',
            'observaciones' => 'Entrega en sede principal',
        ]);

        $contractResp->assertStatus(201)
            ->assertJsonPath('data.estado', 'borrador')
            ->assertJsonPath('data.precio_venta_final', 1500)
            ->assertJsonPath('data.cuota_inicial', 0)
            ->assertJsonPath('data.monto_financiado', 1500)
            ->assertJsonPath('data.cuotas_totales', 24);

        $contratoId = $contractResp->json('data.id');

        $this->assertDatabaseHas('contratos', [
            'id' => $contratoId,
            'cliente_id' => $user->cliente_id,
            'moto_unidad_id' => $this->unidadDisponible->id,
            'estado' => 'borrador',
        ]);

        $this->assertSame(24, PlanPago::withoutGlobalScopes()->where('contrato_id', $contratoId)->count());
        $this->assertSame('reservado', $this->unidadDisponible->fresh()->estado);
        $this->assertDatabaseHas('inventory_movements', [
            'moto_unidad_id' => $this->unidadDisponible->id,
            'tipo' => 'salida',
        ]);
        $this->assertSame(1, Notification::where('user_id', $user->id)->count());

        // Unit no longer appears in available catalog
        $this->getJson('/api/v1/cliente/catalogo')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->unidadSegunda->id);

        // Second client cannot contract the already-reserved unit
        $cliente2 = Cliente::createWithUser([
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'nombre' => 'Jorge',
            'apellido' => 'Rivas',
            'documento' => '27999888',
            'tipo_documento' => 'CI',
            'telefono' => '04128889900',
            'email' => 'jorge@example.com',
            'activo' => true,
        ]);
        $user2 = User::where('cliente_id', $cliente2->id)->firstOrFail();

        Sanctum::actingAs($user2, ['cliente']);
        $this->postJson('/api/v1/cliente/contracts', [
            'moto_unidad_id' => $this->unidadDisponible->id,
            'cuota_inicial' => 0,
            'plazo_semanas' => 48,
            'frecuencia_pago' => 'quincenal',
        ])->assertStatus(422);

        $this->assertSame(1, Contrato::withoutGlobalScopes()->count());
        $this->assertSame(1, InventoryMovement::count());
    }
}
