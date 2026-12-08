<?php

namespace App\Http\Controllers\Api\V1\Cliente;

use App\Models\Contrato;
use App\Models\Notification;
use App\Models\PagoReporte;
use App\Models\PlanPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends BaseClienteController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $cliente = $this->resolveCliente($request);
        $rate = $this->latestExchangeRate();

        $contratos = Contrato::withoutGlobalScope('multitenancy')
            ->where('cliente_id', $cliente->id)
            ->get();

        $contratosActivos = $contratos->whereIn('estado', ['activo', 'mora'])->count();
        $saldoPendienteUsd = round((float) $contratos->whereIn('estado', ['activo', 'mora'])->sum('saldo_pendiente'), 2);
        $saldoPendienteBs = $this->toBolivares($saldoPendienteUsd, $rate);

        $cuotasAbiertas = PlanPago::withoutGlobalScope('multitenancy')
            ->with(['contrato' => fn ($q) => $q->withoutGlobalScopes()])
            ->whereHas('contrato', fn ($q) => $q->withoutGlobalScope('multitenancy')->where('cliente_id', $cliente->id))
            ->whereIn('estado', ['pendiente', 'parcial', 'vencido'])
            ->orderBy('fecha_vencimiento')
            ->orderBy('numero_cuota')
            ->get();

        $today = now()->startOfDay();
        $cuotasVencidas = $cuotasAbiertas->filter(function (PlanPago $cuota) use ($today) {
            return $cuota->estado === 'vencido' || ($cuota->fecha_vencimiento && $cuota->fecha_vencimiento->lt($today));
        })->count();

        $proximaCuota = $cuotasAbiertas->first();

        $estadoCuenta = $cuotasVencidas > 0
            ? 'mora'
            : ($saldoPendienteUsd > 0 ? 'pendiente' : 'al_dia');

        $reportesPendientes = PagoReporte::withoutGlobalScope('multitenancy')
            ->where('cliente_id', $cliente->id)
            ->where('estado', PagoReporte::ESTADO_PENDIENTE)
            ->count();

        $notificacionesSinLeer = Notification::query()
            ->where('user_id', $user->id)
            ->unread()
            ->count();

        return response()->json([
            'data' => [
                'estado_cuenta' => $estadoCuenta,
                'contratos_activos' => $contratosActivos,
                'total_contratos' => $contratos->count(),
                'saldo_pendiente_usd' => $saldoPendienteUsd,
                'saldo_pendiente_bs' => $saldoPendienteBs,
                'cuotas_pendientes' => $cuotasAbiertas->count(),
                'cuotas_vencidas' => $cuotasVencidas,
                'proxima_cuota' => $proximaCuota ? [
                    'id' => $proximaCuota->id,
                    'contrato_id' => $proximaCuota->contrato_id,
                    'numero_contrato' => $proximaCuota->contrato?->numero_contrato,
                    'numero_cuota' => $proximaCuota->numero_cuota,
                    'fecha_vencimiento' => $proximaCuota->fecha_vencimiento?->toDateString(),
                    'monto_total' => (float) $proximaCuota->monto_total,
                    'saldo_pendiente' => (float) $proximaCuota->saldo_pendiente,
                    'monto_bs' => $this->toBolivares((float) $proximaCuota->saldo_pendiente, $rate),
                    'dias_retraso' => (int) $proximaCuota->dias_retraso,
                    'estado' => $proximaCuota->estado,
                ] : null,
                'tasa_bcv' => $rate ? [
                    'usd_rate' => (float) $rate->usd_rate,
                    'eur_rate' => $rate->eur_rate ? (float) $rate->eur_rate : null,
                    'date' => $rate->date?->toDateString(),
                    'source' => $rate->source,
                ] : null,
                'reportes_pendientes' => $reportesPendientes,
                'notificaciones_sin_leer' => $notificacionesSinLeer,
                'must_change_password' => (bool) $user->must_change_password,
            ],
        ]);
    }

    public function exchangeRate(): JsonResponse
    {
        $rate = $this->latestExchangeRate();

        return response()->json([
            'data' => $rate ? [
                'usd_rate' => (float) $rate->usd_rate,
                'eur_rate' => $rate->eur_rate ? (float) $rate->eur_rate : null,
                'date' => $rate->date?->toDateString(),
                'fetch_time' => $rate->fetch_time?->format('H:i:s'),
                'source' => $rate->source,
            ] : null,
        ]);
    }
}
