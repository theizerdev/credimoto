<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClienteBiometricAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createClienteUser(): array
    {
        $empresa = Empresa::create([
            'razon_social' => 'CrediMoto Test C.A.',
            'documento' => 'J-12345678-9',
            'status' => true,
        ]);

        $sucursal = Sucursal::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sede Caracas',
            'status' => true,
        ]);

        $cliente = Cliente::create([
            'nombre' => 'María',
            'apellido' => 'Gómez',
            'documento' => '25444333',
            'tipo_documento' => 'CI',
            'telefono' => '04121234567',
            'email' => 'maria@example.com',
            'activo' => true,
            'empresa_id' => $empresa->id,
            'sucursal_id' => $sucursal->id,
        ]);

        $user = User::create([
            'name' => $cliente->nombre_completo,
            'username' => 'mariagomez',
            'email' => 'maria@example.com',
            'password' => Hash::make('Password123!'),
            'empresa_id' => $empresa->id,
            'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id,
            'status' => true,
            'must_change_password' => false,
        ]);

        return [$user, $cliente];
    }

    public function test_cliente_can_enable_verify_login_and_disable_biometric_device(): void
    {
        [$user, $cliente] = $this->createClienteUser();
        $token = $user->createToken('test-phone', ['cliente'])->plainTextToken;
        $deviceId = 'cm-11111111-2222-4333-8444-555555555555';

        // 1. Enable biometric device while authenticated
        $enableResponse = $this->withToken($token)->postJson('/api/v1/cliente/me/biometric/enable', [
            'device_id' => $deviceId,
            'device_name' => 'Samsung Galaxy S24',
            'platform' => 'android',
        ]);

        $enableResponse->assertCreated()
            ->assertJsonPath('data.cliente_id', $cliente->id)
            ->assertJsonPath('data.device_id', $deviceId)
            ->assertJsonPath('data.authorized', true);

        $secret = $enableResponse->json('data.biometric_secret');
        $this->assertNotEmpty($secret);
        $this->assertDatabaseHas('cliente_biometric_devices', [
            'cliente_id' => $cliente->id,
            'user_id' => $user->id,
            'device_id' => $deviceId,
            'activo' => 1,
        ]);

        // 2. Public biometric status confirms device is authorized in DB
        $this->postJson('/api/v1/cliente/auth/biometric/status', [
            'cliente_id' => $cliente->id,
            'device_id' => $deviceId,
        ])->assertOk()
            ->assertJsonPath('data.authorized', true)
            ->assertJsonPath('data.cliente_nombre', 'María Gómez');

        // 3. Rejects biometric login with wrong secret
        $this->postJson('/api/v1/cliente/auth/biometric/login', [
            'cliente_id' => $cliente->id,
            'device_id' => $deviceId,
            'biometric_secret' => str_repeat('x', 64),
        ])->assertUnauthorized();

        // 4. Succeeds biometric login with valid secret and returns fresh Sanctum token
        $loginResponse = $this->postJson('/api/v1/cliente/auth/biometric/login', [
            'cliente_id' => $cliente->id,
            'device_id' => $deviceId,
            'biometric_secret' => $secret,
            'device_name' => 'Samsung Galaxy S24',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('data.cliente.id', $cliente->id)
            ->assertJsonPath('data.token_type', 'Bearer');
        $this->assertNotEmpty($loginResponse->json('data.token'));

        // 5. Disable biometric device revokes authorization
        $this->withToken($token)->deleteJson('/api/v1/cliente/me/biometric', [
            'device_id' => $deviceId,
        ])->assertOk();

        $this->postJson('/api/v1/cliente/auth/biometric/status', [
            'cliente_id' => $cliente->id,
            'device_id' => $deviceId,
        ])->assertOk()
            ->assertJsonPath('data.authorized', false);

        $this->postJson('/api/v1/cliente/auth/biometric/login', [
            'cliente_id' => $cliente->id,
            'device_id' => $deviceId,
            'biometric_secret' => $secret,
        ])->assertUnauthorized();
    }
}
