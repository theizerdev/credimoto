<?php

namespace App\Http\Controllers\Api\V1\Cliente;

use App\Models\Contrato;
use App\Models\Pago;
use App\Models\PagoReporte;
use App\Models\PlanPago;
use Dompdf\Dompdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PagoController extends BaseClienteController
{
    public function index(Request $request): JsonResponse
    {
        $cliente = $this->resolveCliente($request);

        $paginator = Pago::withoutGlobalScope('multitenancy')
            ->with([
                'serieModel',
                'detalles.conceptoPago',
                'detalles.planPago' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->where('cliente_id', $cliente->id)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        $items = $paginator->getCollection()->map(function (Pago $pago) {
            return [
                'id' => $pago->id,
                'numero_completo' => $pago->numero_completo,
                'tipo_pago' => $pago->tipo_pago,
                'fecha' => $pago->fecha?->toDateString(),
                'metodo_pago' => $pago->metodo_pago,
                'referencia' => $pago->referencia,
                'total_usd' => (float) $pago->total,
                'tasa_cambio' => $pago->tasa_cambio ? (float) $pago->tasa_cambio : null,
                'total_bolivares' => $pago->total_bolivares ? (float) $pago->total_bolivares : null,
                'estado' => $pago->estado,
                'detalles' => $pago->detalles->map(fn ($detalle) => [
                    'id' => $detalle->id,
                    'descripcion' => $detalle->descripcion,
                    'concepto' => $detalle->conceptoPago?->nombre,
                    'numero_cuota' => $detalle->planPago?->numero_cuota,
                    'cantidad' => (float) $detalle->cantidad,
                    'precio_unitario' => (float) $detalle->precio_unitario,
                    'subtotal' => (float) $detalle->subtotal,
                ])->values(),
            ];
        })->values();

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function receiptPdf(Request $request, int $id): Response
    {
        $cliente = $this->resolveCliente($request);

        $pago = Pago::withoutGlobalScope('multitenancy')
            ->with([
                'empresa',
                'sucursal',
                'cliente' => fn ($q) => $q->withoutGlobalScopes(),
                'serieModel',
                'detalles.conceptoPago',
                'detalles.planPago' => fn ($q) => $q->withoutGlobalScopes()->with(['contrato' => fn ($cq) => $cq->withoutGlobalScopes()]),
            ])
            ->where('cliente_id', $cliente->id)
            ->findOrFail($id);

        $html = view('pdf.cliente-recibo', [
            'pago' => $pago,
            'cliente' => $cliente,
            'empresa' => $pago->empresa,
            'sucursal' => $pago->sucursal,
        ])->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'recibo-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $pago->numero_completo ?: (string) $pago->id) . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    public function reportsIndex(Request $request): JsonResponse
    {
        $cliente = $this->resolveCliente($request);

        $paginator = PagoReporte::withoutGlobalScope('multitenancy')
            ->with([
                'contrato' => fn ($q) => $q->withoutGlobalScopes(),
                'planPago' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->where('cliente_id', $cliente->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        $items = $paginator->getCollection()->map(fn (PagoReporte $reporte) => $this->formatReport($reporte))->values();

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function reportsStore(Request $request): JsonResponse
    {
        $cliente = $this->resolveCliente($request);

        $validated = $request->validate([
            'contrato_id' => ['required', 'integer'],
            'plan_pago_id' => ['nullable', 'integer'],
            'metodo_pago' => ['required', 'in:pago_movil,transferencia,efectivo,punto_de_venta,zelle,binance,otro'],
            'banco_origen' => ['nullable', 'string', 'max:100'],
            'referencia' => ['required', 'string', 'min:4', 'max:80'],
            'monto_usd' => ['required', 'numeric', 'gt:0'],
            'monto_bs' => ['nullable', 'numeric', 'min:0'],
            'fecha_pago' => ['required', 'date', 'before_or_equal:today'],
            'notas' => ['nullable', 'string', 'max:500'],
            'comprobante' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $contrato = Contrato::withoutGlobalScope('multitenancy')
            ->where('cliente_id', $cliente->id)
            ->find($validated['contrato_id']);

        if (!$contrato) {
            throw ValidationException::withMessages([
                'contrato_id' => ['El contrato seleccionado no pertenece a tu cuenta.'],
            ]);
        }

        $planPago = null;
        if (!empty($validated['plan_pago_id'])) {
            $planPago = PlanPago::withoutGlobalScope('multitenancy')
                ->where('contrato_id', $contrato->id)
                ->find($validated['plan_pago_id']);

            if (!$planPago) {
                throw ValidationException::withMessages([
                    'plan_pago_id' => ['La cuota seleccionada no pertenece al contrato indicado.'],
                ]);
            }
        }

        $referencia = strtoupper(trim($validated['referencia']));
        $empresaId = $contrato->empresa_id ?: $cliente->empresa_id;

        $duplicado = PagoReporte::withoutGlobalScope('multitenancy')
            ->where('empresa_id', $empresaId)
            ->where('referencia', $referencia)
            ->whereIn('estado', [PagoReporte::ESTADO_PENDIENTE, PagoReporte::ESTADO_APROBADO])
            ->exists();

        if ($duplicado) {
            throw ValidationException::withMessages([
                'referencia' => ['Ya existe un reporte pendiente o aprobado con esta referencia.'],
            ]);
        }

        $rate = $this->latestExchangeRate();
        $tasaCambio = $rate?->usd_rate ? (float) $rate->usd_rate : null;
        $montoUsd = round((float) $validated['monto_usd'], 2);
        $montoBs = array_key_exists('monto_bs', $validated) && $validated['monto_bs'] !== null
            ? round((float) $validated['monto_bs'], 2)
            : $this->toBolivares($montoUsd, $rate);

        $comprobantePath = null;

        try {
            $reporte = DB::transaction(function () use (
                $request,
                $cliente,
                $contrato,
                $planPago,
                $empresaId,
                $validated,
                $referencia,
                $montoUsd,
                $montoBs,
                $tasaCambio,
                &$comprobantePath
            ): PagoReporte {
                $path = $request->file('comprobante')->store('pago-reportes/' . $empresaId, 'public');

                if (!is_string($path) || $path === '') {
                    throw new RuntimeException('No se pudo almacenar la imagen del comprobante.');
                }

                $comprobantePath = $path;

                return PagoReporte::create([
                    'cliente_id' => $cliente->id,
                    'contrato_id' => $contrato->id,
                    'plan_pago_id' => $planPago?->id,
                    'empresa_id' => $empresaId,
                    'sucursal_id' => $contrato->sucursal_id ?: $cliente->sucursal_id,
                    'metodo_pago' => $validated['metodo_pago'],
                    'banco_origen' => isset($validated['banco_origen']) ? trim($validated['banco_origen']) : null,
                    'referencia' => $referencia,
                    'monto_usd' => $montoUsd,
                    'monto_bs' => $montoBs,
                    'tasa_cambio' => $tasaCambio,
                    'fecha_pago' => $validated['fecha_pago'],
                    'comprobante_path' => $comprobantePath,
                    'notas' => $validated['notas'] ?? null,
                    'estado' => PagoReporte::ESTADO_PENDIENTE,
                ]);
            });
        } catch (Throwable $exception) {
            if ($comprobantePath && !Storage::disk('public')->delete($comprobantePath)) {
                Log::error('No se pudo limpiar el comprobante tras fallar el reporte de pago.', [
                    'path' => $comprobantePath,
                ]);
            }

            throw $exception;
        }

        $reporte->load([
            'contrato' => fn ($q) => $q->withoutGlobalScopes(),
            'planPago' => fn ($q) => $q->withoutGlobalScopes(),
        ]);

        return response()->json([
            'message' => 'Pago reportado exitosamente. Será revisado por administración.',
            'data' => $this->formatReport($reporte),
        ], 201);
    }

    private function formatReport(PagoReporte $reporte): array
    {
        return [
            'id' => $reporte->id,
            'contrato_id' => $reporte->contrato_id,
            'contrato_numero' => $reporte->contrato?->numero_contrato,
            'plan_pago_id' => $reporte->plan_pago_id,
            'cuota_numero' => $reporte->planPago?->numero_cuota,
            'metodo_pago' => $reporte->metodo_pago,
            'banco_origen' => $reporte->banco_origen,
            'referencia' => $reporte->referencia,
            'monto_usd' => (float) $reporte->monto_usd,
            'monto_bs' => $reporte->monto_bs !== null ? (float) $reporte->monto_bs : null,
            'tasa_cambio' => $reporte->tasa_cambio !== null ? (float) $reporte->tasa_cambio : null,
            'fecha_pago' => $reporte->fecha_pago?->toDateString(),
            'comprobante_url' => $reporte->comprobante_url,
            'notas' => $reporte->notas,
            'estado' => $reporte->estado,
            'motivo_rechazo' => $reporte->motivo_rechazo,
            'pago_id' => $reporte->pago_id,
            'revisado_at' => $reporte->revisado_at?->toIso8601String(),
            'created_at' => $reporte->created_at?->toIso8601String(),
        ];
    }
}
