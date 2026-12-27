<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ClienteBiometricDevice;
use App\Models\Contrato;
use App\Models\Empresa;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\Notification;
use App\Models\Sucursal;
use App\Models\User;
use App\Models\UserDeviceToken;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GooglePlayComplianceTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;
    private Sucursal $sucursal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->empresa = Empresa::create([
            'razon_social' => 'Inversiones Danger 3000 C.A',
            'documento' => 'J123456789',
            'telefono' => '04121234567',
            'email' => 'soporte@danger.test',
            'status' => true,
        ]);

        $this->sucursal = Sucursal::create([
            'empresa_id' => $this->empresa->id,
            'nombre' => 'Sede Principal',
            'telefono' => '02121234567',
            'direccion' => 'Av. Principal #10',
        ]);
    }

    private function createClientUser(string $documento = '20123456', string $password = 'Password123!'): array
    {
        $cliente = Cliente::create([
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'nombre' => 'Maria',
            'apellido' => 'Lopez',
            'documento' => $documento,
            'tipo_documento' => 'V',
            'telefono' => '04120001122',
            'email' => "maria{$documento}@example.com",
            'activo' => true,
        ]);

        $user = User::create([
            'name' => $cliente->nombre_completo,
            'username' => 'mlopez' . $documento,
            'email' => $cliente->email,
            'password' => Hash::make($password),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'cliente_id' => $cliente->id,
            'status' => true,
            'must_change_password' => false,
        ]);

        $user->assignRole('Cliente');

        return [$cliente, $user];
    }

    private function createActiveContract(Cliente $cliente): Contrato
    {
        $moto = Moto::create([
            'empresa_id' => $this->empresa->id,
            'marca' => 'Bera',
            'modelo' => 'SBR',
            'anio' => 2026,
            'color_principal' => 'Negro',
            'precio_venta_base' => 1200.00,
            'activo' => true,
        ]);

        $unidad = MotoUnidad::create([
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'moto_id' => $moto->id,
            'vin' => 'VIN-' . uniqid(),
            'numero_motor' => 'MOT-' . uniqid(),
            'numero_chasis' => 'CHS-' . uniqid(),
            'color_especifico' => 'Negro',
            'kilometraje' => 0,
            'costo_compra' => 950.00,
            'condicion' => 'nuevo',
            'precio_venta' => 1200.00,
            'estado' => 'vendido',
            'fecha_ingreso' => now()->toDateString(),
        ]);

        return Contrato::create([
            'numero_contrato' => 'CT-' . uniqid(),
            'cliente_id' => $cliente->id,
            'moto_unidad_id' => $unidad->id,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin_estimada' => now()->addMonths(12)->toDateString(),
            'precio_venta_final' => 1200.00,
            'cuota_inicial' => 0.00,
            'monto_financiado' => 1200.00,
            'tasa_interes_anual' => 0.00,
            'plazo_meses' => 12,
            'plazo_semanas' => 48,
            'dia_pago_mensual' => 5,
            'frecuencia_pago' => 'mensual',
            'estado' => 'activo',
            'saldo_pendiente' => 1200.00,
            'cuotas_pagadas' => 0,
            'cuotas_totales' => 12,
            'cuotas_vencidas' => 0,
        ]);
    }

    public function test_public_legal_pages_return_ok_and_redirects_work(): void
    {
        $this->get('/privacidad')
            ->assertOk()
            ->assertSee('Política de Privacidad')
            ->assertSee('Inversiones Danger 3000 C.A');

        $this->get('/terminos')
            ->assertOk()
            ->assertSee('Términos y Condiciones de Uso')
            ->assertSee('0%');

        $this->get('/eliminar-cuenta')
            ->assertOk()
            ->assertSee('Eliminar Cuenta y Datos Personales');

        $this->get('/soporte')
            ->assertOk()
            ->assertSee('Soporte al Cliente');

        $this->get('/politica-de-privacidad')
            ->assertRedirect(route('legal.privacy'))
            ->assertStatus(301);

        $this->get('/terminos-y-condiciones')
            ->assertRedirect(route('legal.terms'))
            ->assertStatus(301);
    }

    public function test_api_delete_account_rejects_wrong_password(): void
    {
        [, $user] = $this->createClientUser('20999001');
        Sanctum::actingAs($user, ['cliente']);

        $this->deleteJson('/api/v1/cliente/me', [
            'password' => 'WrongPassword!',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->assertTrue((bool) $user->fresh()->status);
    }

    public function test_api_delete_account_without_contracts_removes_tokens_and_anonymizes_records(): void
    {
        [$cliente, $user] = $this->createClientUser('20999002');
        $user->createToken('android-phone', ['cliente']);

        UserDeviceToken::create([
            'user_id' => $user->id,
            'token' => 'ExponentPushToken[test-token-1]',
            'platform' => 'android',
        ]);

        Notification::create([
            'user_id' => $user->id,
            'type' => 'info',
            'title' => 'Bienvenido',
            'message' => 'Mensaje de prueba',
        ]);

        ClienteBiometricDevice::create([
            'cliente_id' => $cliente->id,
            'user_id' => $user->id,
            'device_id' => 'device-12345678',
            'device_name' => 'Pixel 8',
            'platform' => 'android',
            'biometric_secret_hash' => hash('sha256', 'secret-value-12345'),
            'activo' => true,
        ]);

        Sanctum::actingAs($user, ['cliente']);

        $this->deleteJson('/api/v1/cliente/me', [
            'password' => 'Password123!',
            'reason' => 'Ya no uso la app',
        ])
            ->assertOk()
            ->assertJsonPath('data.deleted', true)
            ->assertJsonPath('data.retained_contract_records', false)
            ->assertJsonPath('data.has_active_contracts', false);

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('user_device_tokens', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('cliente_biometric_devices', 0);

        $freshUser = $user->fresh();
        $this->assertFalse((bool) $freshUser->status);
        $this->assertNull($freshUser->cliente_id);
        $this->assertStringStartsWith('deleted_', $freshUser->username);
        $this->assertStringEndsWith('@deleted.local', $freshUser->email);

        $freshCliente = Cliente::withTrashed()->find($cliente->id);
        $this->assertNotNull($freshCliente->deleted_at);
        $this->assertFalse((bool) $freshCliente->activo);
        $this->assertNull($freshCliente->email);
        $this->assertSame('', $freshCliente->telefono);
        $this->assertStringStartsWith('DEL-', $freshCliente->documento);
    }

    public function test_api_delete_account_with_active_contract_preserves_contract_and_revokes_access(): void
    {
        [$cliente, $user] = $this->createClientUser('20999003');
        $contrato = $this->createActiveContract($cliente);
        $user->createToken('android-phone', ['cliente']);

        UserDeviceToken::create([
            'user_id' => $user->id,
            'token' => 'ExponentPushToken[test-token-2]',
            'platform' => 'android',
        ]);

        ClienteBiometricDevice::create([
            'cliente_id' => $cliente->id,
            'user_id' => $user->id,
            'device_id' => 'device-87654321',
            'device_name' => 'Galaxy S24',
            'platform' => 'android',
            'biometric_secret_hash' => hash('sha256', 'secret-value-54321'),
            'activo' => true,
        ]);

        Sanctum::actingAs($user, ['cliente']);

        $this->deleteJson('/api/v1/cliente/me', [
            'password' => 'Password123!',
        ])
            ->assertOk()
            ->assertJsonPath('data.deleted', true)
            ->assertJsonPath('data.retained_contract_records', true)
            ->assertJsonPath('data.has_active_contracts', true);

        $this->assertDatabaseHas('contratos', [
            'id' => $contrato->id,
            'deleted_at' => null,
        ]);

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'deleted_at' => null,
            'documento' => '20999003',
        ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('user_device_tokens', 0);
        $this->assertDatabaseCount('cliente_biometric_devices', 0);

        $freshUser = $user->fresh();
        $this->assertFalse((bool) $freshUser->status);
        $this->assertNull($freshUser->cliente_id);
    }

    public function test_web_delete_account_form_validates_and_deletes_account(): void
    {
        [$cliente, $user] = $this->createClientUser('20999004');

        // Missing checkbox confirmation
        $this->from('/eliminar-cuenta')
            ->post('/eliminar-cuenta', [
                'login' => '20999004',
                'password' => 'Password123!',
            ])
            ->assertRedirect('/eliminar-cuenta')
            ->assertSessionHasErrors(['confirm_deletion']);

        // Wrong password
        $this->from('/eliminar-cuenta')
            ->post('/eliminar-cuenta', [
                'login' => '20999004',
                'password' => 'WrongPassword!',
                'confirm_deletion' => '1',
            ])
            ->assertRedirect('/eliminar-cuenta')
            ->assertSessionHasErrors(['login']);

        $this->assertTrue((bool) $user->fresh()->status);

        // Valid request
        $this->from('/eliminar-cuenta')
            ->post('/eliminar-cuenta', [
                'login' => '20999004',
                'password' => 'Password123!',
                'confirm_deletion' => '1',
                'reason' => 'Prueba web',
            ])
            ->assertRedirect('/eliminar-cuenta')
            ->assertSessionHas('deletion_result');

        $this->assertFalse((bool) $user->fresh()->status);
        $this->assertSoftDeleted('clientes', ['id' => $cliente->id]);
    }
}
