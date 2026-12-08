<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\ConceptoPago;
use App\Models\Notification;
use App\Models\Pago;
use App\Models\PagoReporte;
use App\Models\PlanPago;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PagoReporteService
{
    public function __construct(
        private readonly PagoService $pagoService,
        private readonly ExpoPushService $expoPushService,
    ) {
    }

    public function aprobar(PagoReporte $reporte, User $revisor, ?int $cajaId = null, ?string $observaciones = null): Pago
    {
        return DB::transaction(function () use ($reporte, $revisor, $cajaId, $observaciones): Pago {
            $locked = PagoReporte::withoutGlobalScope('multitenancy')
                ->lockForUpdate()
                ->with([
                    'cliente' => fn ($q) => $q->withoutGlobalScopes(),
                    'contrato' => fn ($q) => $q->withoutGlobalScopes(),
                    'planPago' => fn ($q) => $q->withoutGlobalScopes(),
                ])
                ->findOrFail($reporte->id);

            if ($locked->estado !== PagoReporte::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'reporte' => ['Este reporte ya fue procesado anteriormente.'],
                ]);
            }

            $caja = $this->resolveCaja($locked, $cajaId);
            $planPago = $this->resolvePlanPago($locked);
            $concepto = $this->resolveConcepto($locked->empresa_id);

            $numeroContrato = $locked->contrato?->numero_contrato ?? ('#' . $locked->contrato_id);
            $descripcion = $planPago
                ? "Cuota #{$planPago->numero_cuota} - Contrato {$numeroContrato}"
                : "Abono a contrato {$numeroContrato}";

            $observacionesCombinadas = trim(implode(' | ', array_filter([
                "Reporte App #{$locked->id}",
                $locked->banco_origen ? "Banco: {$locked->banco_origen}" : null,
                $locked->notas,
                $observaciones ? trim($observaciones) : null,
            ])));

            $pago = $this->pagoService->crearPago([
                'tipo_pago' => Pago::TIPO_RECIBO,
                'fecha' => $locked->fecha_pago?->toDateString() ?? now()->toDateString(),
                'cliente_id' => $locked->cliente_id,
                'caja_id' => $caja?->id,
                'user_id' => $revisor->id,
                'metodo_pago' => $locked->metodo_pago,
                'referencia' => $locked->referencia,
                'tasa_cambio' => $locked->tasa_cambio,
                'total_bolivares' => $locked->monto_bs,
                'observaciones' => $observacionesCombinadas,
                'empresa_id' => $locked->empresa_id,
                'sucursal_id' => $locked->sucursal_id,
                'estado' => Pago::ESTADO_APROBADO,
                'detalles' => [
                    [
                        'concepto_pago_id' => $concepto?->id,
                        'plan_pago_id' => $planPago?->id,
                        'descripcion' => $descripcion,
                        'cantidad' => 1,
                        'precio_unitario' => (float) $locked->monto_usd,
                    ],
                ],
            ]);

            if ($caja) {
                $caja->calcularTotales();
            }

            $locked->update([
                'estado' => PagoReporte::ESTADO_APROBADO,
                'pago_id' => $pago->id,
                'revisado_por' => $revisor->id,
                'revisado_at' => now(),
                'motivo_rechazo' => null,
            ]);

            $clientUser = User::query()->where('cliente_id', $locked->cliente_id)->first();
            if ($clientUser) {
                $title = 'Pago aprobado';
                $body = "Tu pago reportado (Ref. {$locked->referencia}) por $"
                    . number_format((float) $locked->monto_usd, 2)
                    . " fue aprobado. Recibo: {$pago->numero_completo}.";

                Notification::create([
                    'user_id' => $clientUser->id,
                    'type' => 'success',
                    'title' => $title,
                    'message' => $body,
                    'data' => [
                        'pago_id' => $pago->id,
                        'pago_reporte_id' => $locked->id,
                        'contrato_id' => $locked->contrato_id,
                    ],
                ]);

                DB::afterCommit(function () use ($clientUser, $title, $body, $pago, $locked): void {
                    $this->expoPushService->sendToUser($clientUser->id, $title, $body, [
                        'type' => 'payment_approved',
                        'pago_id' => $pago->id,
                        'pago_reporte_id' => $locked->id,
                        'contrato_id' => $locked->contrato_id,
                    ]);
                });
            }

            return $pago;
        });
    }

    public function rechazar(PagoReporte $reporte, User $revisor, string $motivo): PagoReporte
    {
        return DB::transaction(function () use ($reporte, $revisor, $motivo): PagoReporte {
            $locked = PagoReporte::withoutGlobalScope('multitenancy')
                ->lockForUpdate()
                ->findOrFail($reporte->id);

            if ($locked->estado !== PagoReporte::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'reporte' => ['Este reporte ya fue procesado anteriormente.'],
                ]);
            }

            $motivoLimpio = trim($motivo);

            $locked->update([
                'estado' => PagoReporte::ESTADO_RECHAZADO,
                'motivo_rechazo' => $motivoLimpio,
                'revisado_por' => $revisor->id,
                'revisado_at' => now(),
            ]);

            $clientUser = User::query()->where('cliente_id', $locked->cliente_id)->first();
            if ($clientUser) {
                $title = 'Pago reportado rechazado';
                $body = "Tu reporte de pago (Ref. {$locked->referencia}) fue rechazado. Motivo: {$motivoLimpio}";

                Notification::create([
                    'user_id' => $clientUser->id,
                    'type' => 'warning',
                    'title' => $title,
                    'message' => $body,
                    'data' => [
                        'pago_reporte_id' => $locked->id,
                        'contrato_id' => $locked->contrato_id,
                    ],
                ]);

                DB::afterCommit(function () use ($clientUser, $title, $body, $locked): void {
                    $this->expoPushService->sendToUser($clientUser->id, $title, $body, [
                        'type' => 'payment_rejected',
                        'pago_reporte_id' => $locked->id,
                        'contrato_id' => $locked->contrato_id,
                    ]);
                });
            }

            return $locked->fresh();
        });
    }

    private function resolveCaja(PagoReporte $reporte, ?int $cajaId): ?Caja
    {
        if ($cajaId) {
            return Caja::withoutGlobalScope('multitenancy')->find($cajaId);
        }

        $query = Caja::withoutGlobalScope('multitenancy')
            ->where('empresa_id', $reporte->empresa_id)
            ->where('estado', 'abierta');

        if ($reporte->sucursal_id) {
            $enSucursal = (clone $query)
                ->where('sucursal_id', $reporte->sucursal_id)
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->first();

            if ($enSucursal) {
                return $enSucursal;
            }
        }

        return $query->orderByDesc('fecha')->orderByDesc('id')->first();
    }

    private function resolvePlanPago(PagoReporte $reporte): ?PlanPago
    {
        if ($reporte->planPago) {
            return $reporte->planPago;
        }

        return PlanPago::withoutGlobalScope('multitenancy')
            ->where('contrato_id', $reporte->contrato_id)
            ->whereIn('estado', ['pendiente', 'parcial', 'vencido'])
            ->orderBy('fecha_vencimiento')
            ->orderBy('numero_cuota')
            ->first();
    }

    private function resolveConcepto(int $empresaId): ?ConceptoPago
    {
        $mensualidad = ConceptoPago::withoutGlobalScope('multitenancy')
            ->where('empresa_id', $empresaId)
            ->where('activo', true)
            ->where(function ($q) {
                $q->where('nombre', 'like', '%Mensualidad%')
                    ->orWhere('nombre', 'like', '%Cuota%');
            })
            ->first();

        if ($mensualidad) {
            return $mensualidad;
        }

        return ConceptoPago::withoutGlobalScope('multitenancy')
            ->where('empresa_id', $empresaId)
            ->where('activo', true)
            ->orderBy('id')
            ->first();
    }
}
