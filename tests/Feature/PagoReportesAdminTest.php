<?php

namespace Tests\Feature;

use App\Livewire\Admin\Pagos\Reportes\Index as ReportesIndex;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\ConceptoPago;
use App\Models\Contrato;
use App\Models\Empresa;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\Notification;
use App\Models\Pago;
use App\Models\PagoReporte;
use App\Models\PlanPago;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PagoReportesAdminTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;
    private Sucursal $sucursal;
    private User $adminUser;
    private Cliente $cliente;
    private User $clientUser;
    private Contrato $contrato;
    private PlanPago $cuota;
    private Caja $caja;
    private ConceptoPago $concepto;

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
            'nombre' => 'Sede Centro',
            'telefono' => '02121234567',
            'direccion' => 'Av. Bolívar #20',
        ]);

        $this->adminUser = User::create([
            'name' => 'Cajero Admin',
            'username' => 'cajeroadmin',
            'email' => 'cajero@danger.test',
            'password' => Hash::make('password123'),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'status' => true,
        ]);
        $this->adminUser->forceFill(['email_verified_at' => now()])->save();
        $this->adminUser->givePermissionTo([
            Permission::findOrCreate('access pagos', 'web'),
            Permission::findOrCreate('create pagos', 'web'),
            Permission::findOrCreate('edit pagos', 'web'),
        ]);

        $this->cliente = Cliente::createWithUser([
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'nombre' => 'Pedro',
            'apellido' => 'Mendoza',
            'documento' => '18999000',
            'tipo_documento' => 'CI',
            'telefono' => '04149990000',
            'email' => 'pedro@example.com',
            'activo' => true,
        ]);
        $this->clientUser = User::where('cliente_id', $this->cliente->id)->firstOrFail();

        $moto = Moto::create([
            'marca' => 'Bera',
            'modelo' => 'SBR-150',
            'anio' => 2026,
            'color_principal' => 'Negro',
            'precio_venta_base' => 1400,
            'costo_referencial' => 1100,
            'empresa_id' => $this->empresa->id,
        ]);

        $unidad = MotoUnidad::create([
            'moto_id' => $moto->id,
            'vin' => 'VIN-ADMIN-001',
            'numero_motor' => 'MOT-ADMIN-001',
            'numero_chasis' => 'CHS-ADMIN-001',
            'color_especifico' => 'Negro',
            'kilometraje' => 0,
            'costo_compra' => 1100,
            'precio_venta' => 1400,
            'estado' => 'vendido',
            'condicion' => 'nuevo',
            'fecha_ingreso' => now()->toDateString(),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);

        $this->contrato = Contrato::create([
            'numero_contrato' => 'CON-ADM-001',
            'cliente_id' => $this->cliente->id,
            'moto_unidad_id' => $unidad->id,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin_estimada' => now()->addMonths(3)->toDateString(),
            'precio_venta_final' => 1400,
            'cuota_inicial' => 1100,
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

        $this->cuota = PlanPago::create([
            'contrato_id' => $this->contrato->id,
            'numero_cuota' => 1,
            'tipo_cuota' => 'mensual',
            'fecha_vencimiento' => now()->addDays(7)->toDateString(),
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

        $this->caja = Caja::create([
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'user_id' => $this->adminUser->id,
            'fecha' => now()->toDateString(),
            'numero_corte' => 1,
            'monto_inicial' => 50,
            'estado' => 'abierta',
            'fecha_apertura' => now(),
        ]);

        $this->concepto = ConceptoPago::create([
            'nombre' => 'Mensualidad',
            'descripcion' => 'Pago de cuota mensual',
            'activo' => true,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
        ]);
    }

    public function test_unauthorized_user_cannot_access_payment_reports_inbox(): void
    {
        $noPermsUser = User::create([
            'name' => 'Sin Permisos',
            'username' => 'sinperms',
            'email' => 'sinperms@danger.test',
            'password' => Hash::make('password123'),
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'status' => true,
        ]);
        $noPermsUser->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($noPermsUser)
            ->get(route('admin.pagos.reportes.index'))
            ->assertStatus(403);
    }

    public function test_admin_can_view_and_approve_pending_payment_report(): void
    {
        $reporte = PagoReporte::create([
            'cliente_id' => $this->cliente->id,
            'contrato_id' => $this->contrato->id,
            'plan_pago_id' => $this->cuota->id,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'metodo_pago' => 'pago_movil',
            'banco_origen' => 'Banesco',
            'referencia' => 'PM-778899',
            'monto_usd' => 100,
            'monto_bs' => 5200,
            'tasa_cambio' => 52,
            'fecha_pago' => now()->toDateString(),
            'comprobante_path' => 'pago-reportes/1/test.jpg',
            'notas' => 'Pago cuota 1',
            'estado' => PagoReporte::ESTADO_PENDIENTE,
        ]);

        $this->actingAs($this->adminUser);

        $this->get(route('admin.pagos.reportes.index'))
            ->assertOk()
            ->assertSee('PM-778899')
            ->assertSee('Pedro Mendoza');

        $component = Livewire::test(ReportesIndex::class)
            ->assertSee('PM-778899')
            ->call('openReviewModal', $reporte->id)
            ->assertSet('showReviewModal', true)
            ->assertSet('cajaAbiertaId', $this->caja->id)
            ->set('observacionesAprobacion', 'Verificado en Banesco')
            ->call('aprobar');

        $component->assertSet('showReviewModal', false);

        $reporte->refresh();
        $this->assertSame(PagoReporte::ESTADO_APROBADO, $reporte->estado);
        $this->assertNotNull($reporte->pago_id);
        $this->assertSame($this->adminUser->id, $reporte->revisado_por);
        $this->assertNotNull($reporte->revisado_at);

        $pago = Pago::findOrFail($reporte->pago_id);
        $this->assertSame(Pago::ESTADO_APROBADO, $pago->estado);
        $this->assertSame('100.00', (string) $pago->total);
        $this->assertSame('PM-778899', $pago->referencia);
        $this->assertCount(1, $pago->detalles);

        $this->cuota->refresh();
        $this->assertSame('pagado', $this->cuota->estado);
        $this->assertSame('0.00', (string) $this->cuota->saldo_pendiente);

        $this->contrato->refresh();
        $this->assertSame(1, $this->contrato->cuotas_pagadas);

        $this->caja->refresh();
        $this->assertSame('100.00', (string) $this->caja->total_transferencias);
        $this->assertSame('100.00', (string) $this->caja->total_ingresos);
        $this->assertSame('150.00', (string) $this->caja->monto_final);

        $notif = Notification::where('user_id', $this->clientUser->id)->first();
        $this->assertNotNull($notif);
        $this->assertSame('success', $notif->type);
        $this->assertStringContainsString('PM-778899', $notif->message);

        // Second approval attempt must not create a duplicate Pago
        Livewire::test(ReportesIndex::class)
            ->set('selectedReporteId', $reporte->id)
            ->call('aprobar');

        $this->assertSame(1, Pago::count());
    }

    public function test_admin_can_reject_report_and_client_can_resubmit_same_reference(): void
    {
        Storage::fake('public');

        $reporte = PagoReporte::create([
            'cliente_id' => $this->cliente->id,
            'contrato_id' => $this->contrato->id,
            'plan_pago_id' => $this->cuota->id,
            'empresa_id' => $this->empresa->id,
            'sucursal_id' => $this->sucursal->id,
            'metodo_pago' => 'transferencia',
            'banco_origen' => 'Mercantil',
            'referencia' => 'TRF-554433',
            'monto_usd' => 100,
            'monto_bs' => 5200,
            'tasa_cambio' => 52,
            'fecha_pago' => now()->toDateString(),
            'comprobante_path' => 'pago-reportes/1/borroso.jpg',
            'estado' => PagoReporte::ESTADO_PENDIENTE,
        ]);

        $this->actingAs($this->adminUser);

        Livewire::test(ReportesIndex::class)
            ->call('openRejectModal', $reporte->id)
            ->assertSet('showRejectModal', true)
            ->call('rechazar')
            ->assertHasErrors(['motivoRechazo' => 'required']);

        Livewire::test(ReportesIndex::class)
            ->call('openRejectModal', $reporte->id)
            ->set('motivoRechazo', 'Comprobante ilegible, por favor vuelve a subirlo.')
            ->call('rechazar')
            ->assertHasNoErrors()
            ->assertSet('showRejectModal', false);

        $reporte->refresh();
        $this->assertSame(PagoReporte::ESTADO_RECHAZADO, $reporte->estado);
        $this->assertSame('Comprobante ilegible, por favor vuelve a subirlo.', $reporte->motivo_rechazo);
        $this->assertSame($this->adminUser->id, $reporte->revisado_por);
        $this->assertSame(0, Pago::count());

        $this->cuota->refresh();
        $this->assertSame('pendiente', $this->cuota->estado);

        $notif = Notification::where('user_id', $this->clientUser->id)->first();
        $this->assertNotNull($notif);
        $this->assertSame('warning', $notif->type);
        $this->assertStringContainsString('Comprobante ilegible', $notif->message);

        // Client can resubmit the same reference after rejection
        Sanctum::actingAs($this->clientUser, ['cliente']);
        $this->post('/api/v1/cliente/payment-reports', [
            'contrato_id' => $this->contrato->id,
            'plan_pago_id' => $this->cuota->id,
            'metodo_pago' => 'transferencia',
            'banco_origen' => 'Mercantil',
            'referencia' => 'TRF-554433',
            'monto_usd' => 100,
            'fecha_pago' => now()->toDateString(),
            'comprobante' => UploadedFile::fake()->image('nitido.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $this->assertSame(2, PagoReporte::withoutGlobalScope('multitenancy')->count());
    }
}
