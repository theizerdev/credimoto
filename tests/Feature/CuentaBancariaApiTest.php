<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\CuentaBancaria;
use App\Models\Empresa;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\CuentaBancariaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CuentaBancariaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_and_cliente_bank_accounts_endpoint_return_only_active_company_accounts(): void
    {
        $empresa = Empresa::create([
            'razon_social' => 'Inversiones Danger 3000 C.A.',
            'documento' => 'J-40158380-6',
            'telefono' => '0412-245-1222',
            'status' => true,
        ]);

        $otraEmpresa = Empresa::create([
            'razon_social' => 'Otra Empresa C.A.',
            'documento' => 'J-99999999-9',
            'status' => true,
        ]);

        $sucursal = Sucursal::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sede Principal',
            'status' => true,
        ]);

        $this->seed(CuentaBancariaSeeder::class);

        $this->assertGreaterThanOrEqual(4, CuentaBancaria::withoutGlobalScopes()->where('empresa_id', $empresa->id)->count());

        // Deactivate one account to verify inactive ones are excluded
        CuentaBancaria::withoutGlobalScopes()
            ->where('empresa_id', $empresa->id)
            ->where('metodo_pago', 'transferencia')
            ->where('banco', 'Mercantil')
            ->update(['activo' => false]);

        $cliente = Cliente::create([
            'nombre' => 'Carlos',
            'apellido' => 'Pérez',
            'documento' => '21111222',
            'tipo_documento' => 'CI',
            'telefono' => '04141112233',
            'email' => 'carlos@example.com',
            'activo' => true,
            'empresa_id' => $empresa->id,
            'sucursal_id' => $sucursal->id,
        ]);

        $user = User::create([
            'name' => $cliente->nombre_completo,
            'username' => 'carlosperez',
            'email' => 'carlos@example.com',
            'password' => Hash::make('Password123!'),
            'empresa_id' => $empresa->id,
            'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id,
            'status' => true,
            'must_change_password' => false,
        ]);

        $token = $user->createToken('test', ['cliente'])->plainTextToken;

        // Filter by pago_movil
        $pmResponse = $this->withToken($token)->getJson('/api/v1/cliente/bank-accounts?metodo_pago=pago_movil');
        $pmResponse->assertOk();
        $pmData = $pmResponse->json('data');
        $this->assertCount(2, $pmData);
        foreach ($pmData as $item) {
            $this->assertSame('pago_movil', $item['metodo_pago']);
            $this->assertNotEmpty($item['telefono']);
        }

        // Filter by transferencia (only 1 active because Mercantil was deactivated)
        $trResponse = $this->withToken($token)->getJson('/api/v1/cliente/bank-accounts?metodo_pago=transferencia');
        $trResponse->assertOk();
        $trData = $trResponse->json('data');
        $this->assertCount(1, $trData);
        $this->assertSame('Banesco', $trData[0]['banco']);
        $this->assertNotEmpty($trData[0]['numero_cuenta']);

        // Never leaks other company accounts
        $allResponse = $this->withToken($token)->getJson('/api/v1/cliente/bank-accounts');
        $allResponse->assertOk();
        $this->assertCount(3, $allResponse->json('data'));
        $this->assertNotEquals($otraEmpresa->id, $empresa->id);
    }
}
