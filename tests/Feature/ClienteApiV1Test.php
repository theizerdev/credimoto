<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Empresa;
use App\Models\ExchangeRate;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\MotoUnidadFoto;
use App\Models\Notification;
use App\Models\Pago;
use App\Models\PagoDetalle;
use App\Models\PagoReporte;
use App\Models\PlanPago;
use App\Models\Sucursal;
use App\Models\User;
use App\Models\UserDeviceToken;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClienteApiV1Test extends TestCase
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
            'email' => 'empresa@danger.test',
        ]);

        $this->sucursal = Sucursal::create([
            'empresa_id' => $this->empresa->id,
            'nombre' => 'Sede Principal',
            'telefono' => '02121234567',
            'direccion' => 'Av. Principal #10',
        ]);
    }

    public function test_login_supports_email_username_and_documento_and_rejects_non_client_users(): void
    {
        $cliente = Cliente::createWithUser([
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'nombre' => 'Carlos',
            'apellido' => 'Perez',
            'documento' => '20123456',
            'tipo_documento' => 'CI',
            'telefono' => '04120001122',
            'email' => 'carlos@example.com',
            'activo' => true,
        ]);

        $clientUser = User::where('cliente_id', $cliente->id)->firstOrFail();

        $admin = User::create([
            'name' => 'Admin Interno',
            'username' => 'adminint',
            'email' => 'admin-interno@example.com',
            'password' => Hash::make('secret123'),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'status' => true,
        ]);

        $this->postJson('/api/v1/cliente/auth/login', [
            'login' => $admin->email,
            'password' => 'secret123',
        ])->assertStatus(403);

        $this->postJson('/api/v1/cliente/auth/login', [
            'login' => 'carlos@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401);

        foreach (['carlos@example.com', $clientUser->username, '20123456'] as $loginIdentifier) {
            $response = $this->postJson('/api/v1/cliente/auth/login', [
                'login' => $loginIdentifier,
                'password' => '20123456',
                'device_name' => 'Xiaomi Redmi Note 12',
            ]);

            $response->assertOk()
                ->assertJsonPath('data.token_type', 'Bearer')
                ->assertJsonPath('data.must_change_password', true)
                ->assertJsonPath('data.user.id', $clientUser->id)
                ->assertJsonPath('data.cliente.id', $cliente->id)
                ->assertJsonStructure([
                    'data' => [
                        'token',
                        'token_type',
                        'must_change_password',
                        'user',
                        'cliente',
                        'empresa',
                        'sucursal',
                    ],
                ]);
        }
    }

    public function test_change_password_clears_must_change_password_and_sessions_and_logout_work(): void
    {
        $cliente = Cliente::createWithUser([
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'nombre' => 'Maria',
            'apellido' => 'Rojas',
            'documento' => '22334455',
            'tipo_documento' => 'CI',
            'telefono' => '04141112233',
            'email' => 'maria@example.com',
            'activo' => true,
        ]);

        $user = User::where('cliente_id', $cliente->id)->firstOrFail();
        $this->assertTrue($user->must_change_password);

        $login1 = $this->postJson('/api/v1/cliente/auth/login', [
            'login' => '22334455',
            'password' => '22334455',
            'device_name' => 'Dispositivo 1',
        ])->assertOk();

        $token1 = $login1->json('data.token');

        $login2 = $this->postJson('/api/v1/cliente/auth/login', [
            'login' => '22334455',
            'password' => '22334455',
            'device_name' => 'Dispositivo 2',
        ])->assertOk();

        $token2 = $login2->json('data.token');

        $this->withToken($token1)
            ->putJson('/api/v1/cliente/me/password', [
                'current_password' => 'incorrecta',
                'password' => 'NuevaClave123',
                'password_confirmation' => 'NuevaClave123',
            ])
            ->assertStatus(422);

        $this->withToken($token1)
            ->putJson('/api/v1/cliente/me/password', [
                'current_password' => '22334455',
                'password' => 'NuevaClave123',
                'password_confirmation' => 'NuevaClave123',
            ])
            ->assertOk();

        $this->assertFalse($user->fresh()->must_change_password);

        $sessionsResp = $this->withToken($token1)
            ->getJson('/api/v1/cliente/me/sessions')
            ->assertOk();

        $sessions = $sessionsResp->json('data');
        $this->assertCount(2, $sessions);

        $otherSession = collect($sessions)->firstWhere('is_current', false);
        $this->assertNotNull($otherSession);

        $this->withToken($token1)
            ->deleteJson('/api/v1/cliente/me/sessions/' . $otherSession['id'])
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $otherSession['id']]);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id]);

        $this->withToken($token1)
            ->postJson('/api/v1/cliente/auth/logout')
            ->assertOk();

        $this->assertCount(0, $user->fresh()->tokens);

        // Second token was revoked
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => explode('|', $token2)[0],
        ]);
    }

    public function test_push_token_registration_and_removal(): void
    {
        $cliente = Cliente::createWithUser([
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'nombre' => 'Luis',
            'apellido' => 'Gomez',
            'documento' => '24556677',
            'tipo_documento' => 'CI',
            'telefono' => '04129998877',
            'email' => 'luis@example.com',
            'activo' => true,
        ]);

        $user = User::where('cliente_id', $cliente->id)->firstOrFail();
        Sanctum::actingAs($user, ['cliente']);

        $this->postJson('/api/v1/cliente/devices/push-token', [
            'token' => 'ExponentPushToken[test-token-123]',
            'platform' => 'android',
            'device_name' => 'Moto G54',
            'app_version' => '1.0.0',
        ])->assertOk()
            ->assertJsonPath('data.token', 'ExponentPushToken[test-token-123]')
            ->assertJsonPath('data.platform', 'android');

        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $user->id,
            'token' => 'ExponentPushToken[test-token-123]',
        ]);

        $this->deleteJson('/api/v1/cliente/devices/push-token', [
            'token' => 'ExponentPushToken[test-token-123]',
        ])->assertOk();

        $this->assertSame(0, UserDeviceToken::where('user_id', $user->id)->count());
    }

    public function test_dashboard_exchange_rate_and_cross_client_isolation(): void
    {
        ExchangeRate::create([
            'date' => now()->toDateString(),
            'usd_rate' => 50.0000,
            'eur_rate' => 54.0000,
            'source' => 'bcv',
            'fetch_time' => now()->format('H:i:s'),
        ]);

        [$clienteA, $userA, $contratoA, $cuotaA] = $this->createClientWithContract('11112222', 'CON-A-001');
        [$clienteB, $userB, $contratoB, $cuotaB] = $this->createClientWithContract('33334444', 'CON-B-001');

        $pagoB = Pago::create([
            'serie' => 'R001',
            'numero' => '00000001',
            'numero_completo' => 'R001-00000001',
            'tipo_pago' => 'recibo',
            'fecha' => now()->toDateString(),
            'cliente_id' => $clienteB->id,
            'user_id' => $userB->id,
            'subtotal' => 100,
            'descuento' => 0,
            'total' => 100,
            'tasa_cambio' => 50,
            'total_bolivares' => 5000,
            'metodo_pago' => 'pago_movil',
            'referencia' => 'REF-B-999',
            'estado' => Pago::ESTADO_APROBADO,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);

        Sanctum::actingAs($userA, ['cliente']);

        $this->getJson('/api/v1/cliente/dashboard')
            ->assertOk()
            ->assertJsonPath('data.contratos_activos', 1)
            ->assertJsonPath('data.saldo_pendiente_usd', 300)
            ->assertJsonPath('data.saldo_pendiente_bs', 15000)
            ->assertJsonPath('data.tasa_bcv.usd_rate', 50)
            ->assertJsonPath('data.proxima_cuota.id', $cuotaA->id)
            ->assertJsonPath('data.must_change_password', true);

        $this->getJson('/api/v1/cliente/exchange-rate')
            ->assertOk()
            ->assertJsonPath('data.usd_rate', 50);

        $this->getJson('/api/v1/cliente/contracts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.numero', 'CON-A-001');

        $this->getJson('/api/v1/cliente/contracts/' . $contratoA->id)
            ->assertOk()
            ->assertJsonPath('data.numero', 'CON-A-001')
            ->assertJsonCount(1, 'data.moto.fotos');

        // Cross-client isolation
        $this->getJson('/api/v1/cliente/contracts/' . $contratoB->id)->assertStatus(404);
        $this->get('/api/v1/cliente/payments/' . $pagoB->id . '/receipt-pdf', ['Accept' => 'application/json'])->assertStatus(404);

        Storage::fake('public');
        $this->post('/api/v1/cliente/payment-reports', [
            'contrato_id' => $contratoB->id,
            'metodo_pago' => 'pago_movil',
            'referencia' => '99887766',
            'monto_usd' => 100,
            'fecha_pago' => now()->toDateString(),
            'comprobante' => UploadedFile::fake()->image('capture.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $this->assertDatabaseCount('pago_reportes', 0);
    }

    public function test_payment_report_submission_duplicate_guard_and_pdf_receipt(): void
    {
        Storage::fake('public');

        ExchangeRate::create([
            'date' => now()->toDateString(),
            'usd_rate' => 52.5000,
            'eur_rate' => 56.0000,
            'source' => 'bcv',
            'fetch_time' => now()->format('H:i:s'),
        ]);

        [$cliente, $user, $contrato, $cuota] = $this->createClientWithContract('55667788', 'CON-REP-001');

        $pago = Pago::create([
            'serie' => 'R001',
            'numero' => '00000010',
            'numero_completo' => 'R001-00000010',
            'tipo_pago' => 'recibo',
            'fecha' => now()->toDateString(),
            'cliente_id' => $cliente->id,
            'user_id' => $user->id,
            'subtotal' => 100,
            'descuento' => 0,
            'total' => 100,
            'tasa_cambio' => 52.5000,
            'total_bolivares' => 5250,
            'metodo_pago' => 'pago_movil',
            'referencia' => '12345678',
            'estado' => Pago::ESTADO_APROBADO,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);

        PagoDetalle::create([
            'pago_id' => $pago->id,
            'cliente_id' => $cliente->id,
            'plan_pago_id' => $cuota->id,
            'descripcion' => 'Pago Cuota #1',
            'cantidad' => 1,
            'precio_unitario' => 100,
            'subtotal' => 100,
        ]);
        $pago->calcularTotales();

        Sanctum::actingAs($user, ['cliente']);

        $createResp = $this->post('/api/v1/cliente/payment-reports', [
            'contrato_id' => $contrato->id,
            'plan_pago_id' => $cuota->id,
            'metodo_pago' => 'pago_movil',
            'banco_origen' => 'Banesco',
            'referencia' => 'pm-004455',
            'monto_usd' => 100,
            'fecha_pago' => now()->toDateString(),
            'notas' => 'Pago realizado desde app',
            'comprobante' => UploadedFile::fake()->image('comprobante.jpg'),
        ], ['Accept' => 'application/json']);

        $createResp->assertStatus(201)
            ->assertJsonPath('data.referencia', 'PM-004455')
            ->assertJsonPath('data.monto_usd', 100)
            ->assertJsonPath('data.monto_bs', 5250)
            ->assertJsonPath('data.tasa_cambio', 52.5)
            ->assertJsonPath('data.estado', 'pendiente');

        $reporte = PagoReporte::firstOrFail();
        Storage::disk('public')->assertExists($reporte->comprobante_path);

        // Duplicate reference in pending/approved state must be rejected
        $this->post('/api/v1/cliente/payment-reports', [
            'contrato_id' => $contrato->id,
            'metodo_pago' => 'pago_movil',
            'referencia' => 'PM-004455',
            'monto_usd' => 100,
            'fecha_pago' => now()->toDateString(),
            'comprobante' => UploadedFile::fake()->image('duplicado.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $this->getJson('/api/v1/cliente/payment-reports')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.referencia', 'PM-004455');

        $this->getJson('/api/v1/cliente/payments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.total_usd', 100);

        $pdfResponse = $this->get('/api/v1/cliente/payments/' . $pago->id . '/receipt-pdf');
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());
    }

    public function test_notifications_listing_and_read_isolation(): void
    {
        [$clienteA, $userA] = $this->createClientWithContract('77778888', 'CON-NOT-A');
        [$clienteB, $userB] = $this->createClientWithContract('99990000', 'CON-NOT-B');

        $notifA1 = Notification::create([
            'user_id' => $userA->id,
            'type' => 'info',
            'title' => 'Cuota próxima',
            'message' => 'Tu cuota vence en 3 días.',
        ]);

        $notifA2 = Notification::create([
            'user_id' => $userA->id,
            'type' => 'success',
            'title' => 'Pago aprobado',
            'message' => 'Tu pago fue aprobado.',
        ]);

        $notifB = Notification::create([
            'user_id' => $userB->id,
            'type' => 'warning',
            'title' => 'Aviso privado',
            'message' => 'Solo para cliente B.',
        ]);

        Sanctum::actingAs($userA, ['cliente']);

        $this->getJson('/api/v1/cliente/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.unread_count', 2);

        $this->postJson('/api/v1/cliente/notifications/' . $notifB->id . '/read')
            ->assertStatus(404);

        $this->postJson('/api/v1/cliente/notifications/' . $notifA1->id . '/read')
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->postJson('/api/v1/cliente/notifications/read-all')
            ->assertOk();

        $this->assertSame(0, Notification::where('user_id', $userA->id)->unread()->count());
        $this->assertSame(1, Notification::where('user_id', $userB->id)->unread()->count());
        $this->assertNotNull($notifA2->fresh()->read_at);
    }

    /**
     * @return array{0: Cliente, 1: User, 2: Contrato, 3: PlanPago}
     */
    private function createClientWithContract(string $documento, string $numeroContrato): array
    {
        $cliente = Cliente::createWithUser([
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'nombre' => 'Cliente',
            'apellido' => $documento,
            'documento' => $documento,
            'tipo_documento' => 'CI',
            'telefono' => '0412' . substr($documento, 0, 7),
            'email' => "cliente{$documento}@example.com",
            'activo' => true,
        ]);

        $user = User::where('cliente_id', $cliente->id)->firstOrFail();

        $moto = Moto::firstOrCreate([
            'marca' => 'Bera',
            'modelo' => 'BR-150',
            'anio' => 2026,
            'empresa_id' => $this->empresa->id,
        ], [
            'color_principal' => 'Rojo',
            'precio_venta_base' => 1200,
            'costo_referencial' => 950,
        ]);

        $unidad = MotoUnidad::create([
            'moto_id' => $moto->id,
            'vin' => 'VIN-' . $documento,
            'numero_motor' => 'MOT-' . $documento,
            'numero_chasis' => 'CHS-' . $documento,
            'color_especifico' => 'Rojo',
            'kilometraje' => 0,
            'costo_compra' => 950,
            'precio_venta' => 1200,
            'estado' => 'vendido',
            'condicion' => 'nuevo',
            'fecha_ingreso' => now()->toDateString(),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);

        MotoUnidadFoto::create([
            'moto_unidad_id' => $unidad->id,
            'ruta' => 'moto-unidades/moto-' . $documento . '.jpg',
            'orden' => 0,
        ]);

        $contrato = Contrato::create([
            'numero_contrato' => $numeroContrato,
            'cliente_id' => $cliente->id,
            'moto_unidad_id' => $unidad->id,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin_estimada' => now()->addMonths(3)->toDateString(),
            'precio_venta_final' => 1200,
            'cuota_inicial' => 900,
            'monto_financiado' => 300,
            'tasa_interes_anual' => 0,
            'plazo_meses' => 3,
            'dia_pago_mensual' => 15,
            'frecuencia_pago' => 'mensual',
            'estado' => 'activo',
            'saldo_pendiente' => 300,
            'cuotas_pagadas' => 0,
            'cuotas_totales' => 3,
            'cuotas_vencidas' => 0,
        ]);

        $cuota = PlanPago::create([
            'contrato_id' => $contrato->id,
            'numero_cuota' => 1,
            'tipo_cuota' => 'mensual',
            'fecha_vencimiento' => now()->addDays(5)->toDateString(),
            'monto_capital' => 100,
            'monto_interes' => 0,
            'monto_total' => 100,
            'saldo_pendiente' => 100,
            'monto_pagado' => 0,
            'mora_calculada' => 0,
            'mora_pagada' => 0,
            'dias_retraso' => 0,
            'estado' => 'pendiente',
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);

        return [$cliente, $user, $contrato, $cuota];
    }
}
