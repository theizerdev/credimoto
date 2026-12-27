<?php

namespace App\Http\Controllers\Api\V1\Cliente;

use App\Models\Contrato;
use App\Models\ExchangeRate;
use App\Models\MotoUnidad;
use App\Models\PlanPago;
use App\Services\ContratoFinancingService;
use App\Services\ZonaFinanciamientoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContratoController extends BaseClienteController
{
    public function index(Request $request, ZonaFinanciamientoService $zonaService): JsonResponse
    {
        $cliente = $this->resolveCliente($request)->loadMissing('estado');
        $rate = $this->latestExchangeRate();

        $contratos = Contrato::withoutGlobalScope('multitenancy')
            ->with([
                'unidad' => fn ($q) => $q->withoutGlobalScopes()->with(['moto', 'fotoPrincipal']),
                'sucursal',
            ])
            ->where('cliente_id', $cliente->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Contrato $contrato) use ($rate, $zonaService, $cliente) {
                $unidad = $contrato->unidad;
                $moto = $unidad?->moto;
                $totalCuotas = (int) ($contrato->cuotas_totales ?? 0);
                $cuotasPagadas = (int) ($contrato->cuotas_pagadas ?? 0);
                $progreso = $totalCuotas > 0 ? (int) round(($cuotasPagadas / $totalCuotas) * 100) : 0;
                $saldoUsd = (float) $contrato->saldo_pendiente;

                return [
                    'id' => $contrato->id,
                    'numero' => $contrato->numero_contrato,
                    'estado' => $contrato->estado,
                    'fecha_inicio' => $contrato->fecha_inicio?->toDateString(),
                    'fecha_fin_estimada' => $contrato->fecha_fin_estimada?->toDateString(),
                    'precio_venta_final' => (float) $contrato->precio_venta_final,
                    'cuota_inicial' => (float) $contrato->cuota_inicial,
                    'monto_financiado' => (float) $contrato->monto_financiado,
                    'saldo_pendiente_usd' => $saldoUsd,
                    'saldo_pendiente_bs' => $this->toBolivares($saldoUsd, $rate),
                    'cuotas_pagadas' => $cuotasPagadas,
                    'cuotas_totales' => $totalCuotas,
                    'cuotas_vencidas' => (int) ($contrato->cuotas_vencidas ?? 0),
                    'progreso_porcentaje' => min(100, max(0, $progreso)),
                    'frecuencia_pago' => $contrato->frecuencia_pago,
                    'pago_presencial_oficina' => $zonaService->requiresOfficeCashPaymentForContrato($contrato, $cliente),
                    'sucursal' => $contrato->sucursal ? [
                        'id' => $contrato->sucursal->id,
                        'nombre' => $contrato->sucursal->nombre,
                    ] : null,
                    'moto' => $unidad ? [
                        'marca' => $moto?->marca,
                        'modelo' => $moto?->modelo,
                        'anio' => $moto?->anio,
                        'color' => $unidad->color_especifico ?: $moto?->color_principal,
                        'placa' => $unidad->placa,
                        'vin' => $unidad->vin,
                        'foto_principal_url' => $unidad->fotoPrincipal?->url,
                    ] : null,
                ];
            })
            ->values();

        return response()->json([
            'data' => $contratos,
        ]);
    }

    public function show(Request $request, int $id, ZonaFinanciamientoService $zonaService): JsonResponse
    {
        $cliente = $this->resolveCliente($request)->loadMissing('estado');
        $rate = $this->latestExchangeRate();

        $contrato = Contrato::withoutGlobalScope('multitenancy')
            ->with([
                'unidad' => fn ($q) => $q->withoutGlobalScopes()->with(['moto', 'fotos']),
                'sucursal',
                'planPagos' => fn ($q) => $q->withoutGlobalScopes()->orderBy('numero_cuota'),
            ])
            ->where('cliente_id', $cliente->id)
            ->findOrFail($id);

        return response()->json([
            'data' => $this->formatContratoDetalle($contrato, $rate, $zonaService, $cliente),
        ]);
    }

    public function store(
        Request $request,
        ContratoFinancingService $financingService,
        ZonaFinanciamientoService $zonaService
    ): JsonResponse {
        $cliente = $this->resolveCliente($request)->loadMissing('estado');
        $rate = $this->latestExchangeRate();

        $validated = $request->validate([
            'moto_unidad_id' => ['required', 'integer'],
            'cuota_inicial' => ['required', 'numeric', 'min:0'],
            'plazo_semanas' => ['required', 'integer', 'min:1', 'max:240'],
            'frecuencia_pago' => ['required', 'in:semanal,quincenal,mensual'],
            'dia_pago_mensual' => ['nullable', 'integer', 'min:1', 'max:31'],
            'fecha_inicio' => ['nullable', 'date', 'after_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        $unidad = MotoUnidad::withoutGlobalScope('multitenancy')
            ->where('estado', 'disponible')
            ->whereHas('moto', fn ($q) => $q->where('activo', true))
            ->find((int) $validated['moto_unidad_id']);

        if (!$unidad) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'moto_unidad_id' => ['Esta motocicleta ya no está disponible para contratación.'],
            ]);
        }

        $normalized = $zonaService->validateAndNormalizeContractTerms(
            $cliente,
            (float) $unidad->precio_venta,
            (float) $validated['cuota_inicial'],
            (int) $validated['plazo_semanas'],
            (string) $validated['frecuencia_pago']
        );

        $validated = array_merge($validated, $normalized);

        $contrato = $financingService->crearContratoDesdeApp(
            $cliente,
            (int) $validated['moto_unidad_id'],
            $validated,
            $request->user(),
            $rate?->usd_rate ? (float) $rate->usd_rate : null
        );

        return response()->json([
            'message' => 'Contrato registrado correctamente y motocicleta reservada.',
            'data' => $this->formatContratoDetalle($contrato, $rate, $zonaService, $cliente),
        ], 201);
    }

    private function formatContratoDetalle(
        Contrato $contrato,
        ?ExchangeRate $rate,
        ?ZonaFinanciamientoService $zonaService = null,
        $cliente = null
    ): array {
        $zonaService = $zonaService ?? app(ZonaFinanciamientoService::class);
        $unidad = $contrato->unidad;
        $moto = $unidad?->moto;
        $planPagos = $contrato->planPagos;
        $cuotasFinanciadas = $planPagos->where('numero_cuota', '>', 0);
        $totalCuotas = $cuotasFinanciadas->count() ?: (int) ($contrato->cuotas_totales ?? 0);
        $cuotasPagadas = $cuotasFinanciadas->isNotEmpty()
            ? $cuotasFinanciadas->where('estado', 'pagado')->count()
            : (int) ($contrato->cuotas_pagadas ?? 0);
        $progreso = $totalCuotas > 0 ? (int) round(($cuotasPagadas / $totalCuotas) * 100) : 0;
        $saldoUsd = (float) $contrato->saldo_pendiente;

        return [
            'id' => $contrato->id,
            'numero' => $contrato->numero_contrato,
            'estado' => $contrato->estado,
            'fecha_inicio' => $contrato->fecha_inicio?->toDateString(),
            'fecha_fin_estimada' => $contrato->fecha_fin_estimada?->toDateString(),
            'precio_venta_final' => (float) $contrato->precio_venta_final,
            'cuota_inicial' => (float) $contrato->cuota_inicial,
            'monto_financiado' => (float) $contrato->monto_financiado,
            'saldo_pendiente_usd' => $saldoUsd,
            'saldo_pendiente_bs' => $this->toBolivares($saldoUsd, $rate),
            'cuotas_pagadas' => $cuotasPagadas,
            'cuotas_totales' => $totalCuotas,
            'cuotas_vencidas' => (int) ($contrato->cuotas_vencidas ?? 0),
            'progreso_porcentaje' => min(100, max(0, $progreso)),
            'frecuencia_pago' => $contrato->frecuencia_pago,
            'pago_presencial_oficina' => $zonaService->requiresOfficeCashPaymentForContrato($contrato, $cliente),
            'plazo_semanas' => $contrato->plazo_semanas,
            'plazo_meses' => $contrato->plazo_meses,
            'sucursal' => $contrato->sucursal ? [
                'id' => $contrato->sucursal->id,
                'nombre' => $contrato->sucursal->nombre,
                'telefono' => $contrato->sucursal->telefono,
                'direccion' => $contrato->sucursal->direccion,
            ] : null,
            'moto' => $unidad ? [
                'marca' => $moto?->marca,
                'modelo' => $moto?->modelo,
                'anio' => $moto?->anio,
                'cilindrada' => $moto?->cilindrada,
                'tipo' => $moto?->tipo,
                'color' => $unidad->color_especifico ?: $moto?->color_principal,
                'placa' => $unidad->placa,
                'vin' => $unidad->vin,
                'numero_motor' => $unidad->numero_motor,
                'numero_chasis' => $unidad->numero_chasis,
                'kilometraje' => $unidad->kilometraje,
                'condicion' => $unidad->condicion,
                'fotos' => $unidad->fotos->map(fn ($foto) => [
                    'id' => $foto->id,
                    'url' => $foto->url,
                    'descripcion' => $foto->descripcion,
                ])->values(),
            ] : null,
            'plan_pagos' => $planPagos->map(function (PlanPago $cuota) use ($rate) {
                return [
                    'id' => $cuota->id,
                    'numero_cuota' => $cuota->numero_cuota,
                    'tipo_cuota' => $cuota->tipo_cuota,
                    'fecha_vencimiento' => $cuota->fecha_vencimiento?->toDateString(),
                    'fecha_pago_real' => $cuota->fecha_pago_real?->toDateString(),
                    'monto_capital' => (float) $cuota->monto_capital,
                    'monto_interes' => (float) $cuota->monto_interes,
                    'monto_total' => (float) $cuota->monto_total,
                    'monto_pagado' => (float) $cuota->monto_pagado,
                    'saldo_pendiente' => (float) $cuota->saldo_pendiente,
                    'mora_calculada' => (float) $cuota->mora_calculada,
                    'monto_bs' => $this->toBolivares((float) $cuota->saldo_pendiente, $rate),
                    'dias_retraso' => (int) $cuota->dias_retraso,
                    'estado' => $cuota->estado,
                ];
            })->values(),
        ];
    }

    public function timeline(Request $request): JsonResponse
    {
        $cliente = $this->resolveCliente($request);
        $rate = $this->latestExchangeRate();

        $status = $request->query('status', 'pendientes');
        $from = $request->query('from');
        $to = $request->query('to');

        $query = PlanPago::withoutGlobalScope('multitenancy')
            ->with(['contrato' => fn ($q) => $q->withoutGlobalScopes()])
            ->whereHas('contrato', fn ($q) => $q->withoutGlobalScope('multitenancy')->where('cliente_id', $cliente->id));

        if ($status === 'pendientes') {
            $query->whereIn('estado', ['pendiente', 'parcial', 'vencido']);
        } elseif ($status === 'vencidas') {
            $query->where(function ($q) {
                $q->where('estado', 'vencido')
                    ->orWhere(function ($sub) {
                        $sub->whereIn('estado', ['pendiente', 'parcial'])
                            ->whereDate('fecha_vencimiento', '<', now()->toDateString());
                    });
            });
        } elseif ($status === 'pagadas') {
            $query->where('estado', 'pagado');
        }

        if ($from) {
            $query->whereDate('fecha_vencimiento', '>=', $from);
        }

        if ($to) {
            $query->whereDate('fecha_vencimiento', '<=', $to);
        }

        $cuotas = $query
            ->orderBy('fecha_vencimiento')
            ->orderBy('numero_cuota')
            ->get()
            ->map(function (PlanPago $cuota) use ($rate) {
                return [
                    'id' => $cuota->id,
                    'contrato_id' => $cuota->contrato_id,
                    'numero_contrato' => $cuota->contrato?->numero_contrato,
                    'numero_cuota' => $cuota->numero_cuota,
                    'tipo_cuota' => $cuota->tipo_cuota,
                    'fecha_vencimiento' => $cuota->fecha_vencimiento?->toDateString(),
                    'monto_total' => (float) $cuota->monto_total,
                    'monto_pagado' => (float) $cuota->monto_pagado,
                    'saldo_pendiente' => (float) $cuota->saldo_pendiente,
                    'monto_bs' => $this->toBolivares((float) $cuota->saldo_pendiente, $rate),
                    'dias_retraso' => (int) $cuota->dias_retraso,
                    'estado' => $cuota->estado,
                ];
            })
            ->values();

        return response()->json([
            'data' => $cuotas,
        ]);
    }
}
