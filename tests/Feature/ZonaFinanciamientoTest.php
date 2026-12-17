<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Estado;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\PlanPago;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ZonaFinanciamientoTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;
    private Sucursal $sucursal;
    private MotoUnidad $unidad;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::create([
            'razon_social' => 'Inversiones Danger 3000 C.A.',
            'documento' => 'J-40158380-6',
            'telefono' => '0412-245-1222',
            'status' => true,
        ]);

        $this->sucursal = Sucursal::create([
            'empresa_id' => $this->empresa->id,
            'nombre' => 'Sede Caracas',
            'direccion' => 'Av. Urdaneta, Caracas',
            'telefono' => '0212-555-0100',
            'status' => true,
        ]);

        $moto = Moto::create([
            'empresa_id' => $this->empresa->id,
            'marca' => 'Bera',
            'modelo' => 'SBR 150',
            'anio' => 2026,
            'cilindrada' => '150cc',
            'tipo' => 'Paseo',
            'color_principal' => 'Rojo',
            'precio_venta_base' => 1230,
            'activo' => true,
        ]);

        // 1230 * 40% = 492 inicial, 738 financiado. 738 / 15 = 49.20 -> 15 cuotas de $49 + 1 cuota ajuste de $3
        $this->unidad = MotoUnidad::create([
            'moto_id' => $moto->id,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'vin' => 'VIN-ZONA-0001',
            'color_especifico' => 'Rojo',
            'condicion' => 'nuevo',
            'costo_compra' => 950,
            'precio_venta' => 1230,
            'fecha_ingreso' => now()->toDateString(),
            'estado' => 'disponible',
        ]);
    }

    private function createUserInState(string $codigoEstado, string $doc, string $email): array
    {
        $estado = Estado::where('codigo', $codigoEstado)->firstOrFail();

        $cliente = Cliente::create([
            'nombre' => 'Cliente',
            'apellido' => $estado->nombre,
            'documento' => $doc,
            'tipo_documento' => 'V',
            'telefono' => '04121234567',
            'email' => $email,
            'estado_id' => $estado->id,
            'estado_region' => $estado->nombre,
            'activo' => true,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);

        $user = User::create([
            'name' => $cliente->nombre_completo,
            'username' => 'usr_' . $doc,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'cliente_id' => $cliente->id,
            'status' => true,
            'must_change_password' => false,
        ]);

        $token = $user->createToken('test', ['cliente'])->plainTextToken;

        return [$user, $cliente, $token, $estado];
    }

    public function test_capital_zone_enforces_40_50_initial_integer_cash_rounding_and_blocks_digital_reports(): void
    {
        Storage::fake('public');

        foreach (['VE-A', 'VE-M', 'VE-X'] as $idx => $code) {
            [, , $token] = $this->createUserInState($code, '2000000' . $idx, "cap{$idx}@test.com");

            $this->withToken($token)
                ->getJson('/api/v1/cliente/me')
                ->assertOk()
                ->assertJsonPath('data.cliente.politica_financiamiento.zona', 'capital')
                ->assertJsonPath('data.cliente.politica_financiamiento.porcentajes_inicial', [40, 50])
                ->assertJsonPath('data.cliente.politica_financiamiento.metodos_pago_permitidos', ['efectivo_usd'])
                ->assertJsonPath('data.cliente.politica_financiamiento.pago_presencial_oficina', true);
        }

        [, , $tokenCcs] = $this->createUserInState('VE-A', '29111222', 'ccs@test.com');

        // Rejects invalid initial (20%)
        $this->withToken($tokenCcs)
            ->postJson('/api/v1/cliente/contracts', [
                'moto_unidad_id' => $this->unidad->id,
                'cuota_inicial' => 246,
                'plazo_semanas' => 30,
                'frecuencia_pago' => 'quincenal',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cuota_inicial']);

        // Accepts 40% ($492) -> financiado $738 / 15 = $49.20 -> 15 cuotas de $49 + 1 cuota ajuste de $3 = 16 cuotas
        $contractResp = $this->withToken($tokenCcs)
            ->postJson('/api/v1/cliente/contracts', [
                'moto_unidad_id' => $this->unidad->id,
                'cuota_inicial' => 492,
                'plazo_semanas' => 30,
                'frecuencia_pago' => 'quincenal',
            ])
            ->assertCreated()
            ->assertJsonPath('data.cuota_inicial', 492)
            ->assertJsonPath('data.monto_financiado', 738)
            ->assertJsonPath('data.cuotas_totales', 16);

        $contratoId = $contractResp->json('data.id');
        $cuotas = PlanPago::withoutGlobalScopes()
            ->where('contrato_id', $contratoId)
            ->orderBy('numero_cuota')
            ->get();

        // 1 inicial (#0) + 15 regulares (#1..15) + 1 ajuste (#16) = 17 rows
        $this->assertCount(17, $cuotas);
        $this->assertEquals(492.0, (float) $cuotas[0]->monto_total);
        $this->assertSame('inicial', $cuotas[0]->tipo_cuota);

        for ($i = 1; $i <= 15; $i++) {
            $this->assertEquals(49.0, (float) $cuotas[$i]->monto_total);
        }

        $ajuste = $cuotas[16];
        $this->assertSame(16, $ajuste->numero_cuota);
        $this->assertSame('ajuste', $ajuste->tipo_cuota);
        $this->assertEquals(3.0, (float) $ajuste->monto_total);

        // Exact sum without losing a single cent or having decimals
        $sumFinanciado = $cuotas->slice(1)->sum('monto_total');
        $this->assertEquals(738.0, (float) $sumFinanciado);

        // Capital zone cannot submit pago_movil report
        $this->withToken($tokenCcs)
            ->postJson('/api/v1/cliente/payment-reports', [
                'contrato_id' => $contratoId,
                'plan_pago_id' => $cuotas[1]->id,
                'metodo_pago' => 'pago_movil',
                'referencia' => '123456',
                'monto_usd' => 49,
                'fecha_pago' => now()->toDateString(),
                'comprobante' => UploadedFile::fake()->image('recibo.jpg'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['metodo_pago']);
    }

    public function test_interior_zone_enforces_zero_initial_and_12_month_plan(): void
    {
        [, , $tokenZulia] = $this->createUserInState('VE-V', '28333444', 'zulia@test.com');

        $this->withToken($tokenZulia)
            ->getJson('/api/v1/cliente/me')
            ->assertOk()
            ->assertJsonPath('data.cliente.politica_financiamiento.zona', 'interior')
            ->assertJsonPath('data.cliente.politica_financiamiento.porcentajes_inicial', [0])
            ->assertJsonPath('data.cliente.politica_financiamiento.metodos_pago_permitidos', ['pago_movil', 'transferencia'])
            ->assertJsonPath('data.cliente.politica_financiamiento.pago_presencial_oficina', false);

        // Rejects non-zero initial
        $this->withToken($tokenZulia)
            ->postJson('/api/v1/cliente/contracts', [
                'moto_unidad_id' => $this->unidad->id,
                'cuota_inicial' => 200,
                'plazo_semanas' => 48,
                'frecuencia_pago' => 'mensual',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cuota_inicial']);

        // Accepts 0% inicial, mensual -> 12 cuotas
        $this->withToken($tokenZulia)
            ->postJson('/api/v1/cliente/contracts', [
                'moto_unidad_id' => $this->unidad->id,
                'cuota_inicial' => 0,
                'plazo_semanas' => 48,
                'frecuencia_pago' => 'mensual',
            ])
            ->assertCreated()
            ->assertJsonPath('data.cuota_inicial', 0)
            ->assertJsonPath('data.cuotas_totales', 12)
            ->assertJsonPath('data.monto_financiado', 1230);
    }
}
