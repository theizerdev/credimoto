<?php

namespace App\Http\Controllers\Api\V1\Cliente;

use App\Models\MotoUnidad;
use App\Services\ContratoFinancingService;
use App\Services\ZonaFinanciamientoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogoController extends BaseClienteController
{
    public function index(Request $request): JsonResponse
    {
        $rate = $this->latestExchangeRate();

        $baseAvailable = MotoUnidad::withoutGlobalScope('multitenancy')
            ->where('estado', 'disponible')
            ->whereHas('moto', fn ($q) => $q->where('activo', true));

        $marcas = (clone $baseAvailable)
            ->join('motos', 'moto_unidades.moto_id', '=', 'motos.id')
            ->distinct()
            ->orderBy('motos.marca')
            ->pluck('motos.marca')
            ->filter()
            ->values();

        $tipos = (clone $baseAvailable)
            ->join('motos', 'moto_unidades.moto_id', '=', 'motos.id')
            ->distinct()
            ->orderBy('motos.tipo')
            ->pluck('motos.tipo')
            ->filter()
            ->values();

        $sucursales = (clone $baseAvailable)
            ->join('sucursales', 'moto_unidades.sucursal_id', '=', 'sucursales.id')
            ->select('sucursales.id', 'sucursales.nombre')
            ->distinct()
            ->orderBy('sucursales.nombre')
            ->get()
            ->map(fn ($s) => ['id' => (int) $s->id, 'nombre' => $s->nombre])
            ->values();

        $query = (clone $baseAvailable)
            ->with(['moto', 'fotoPrincipal', 'sucursal', 'empresa']);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('color_especifico', 'like', '%' . $search . '%')
                    ->orWhere('placa', 'like', '%' . $search . '%')
                    ->orWhereHas('moto', function ($mq) use ($search) {
                        $mq->where('marca', 'like', '%' . $search . '%')
                            ->orWhere('modelo', 'like', '%' . $search . '%')
                            ->orWhere('cilindrada', 'like', '%' . $search . '%')
                            ->orWhere('tipo', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($marca = trim((string) $request->query('marca', ''))) {
            $query->whereHas('moto', fn ($mq) => $mq->where('marca', $marca));
        }

        if ($tipo = trim((string) $request->query('tipo', ''))) {
            $query->whereHas('moto', fn ($mq) => $mq->where('tipo', $tipo));
        }

        if ($sucursalId = $request->query('sucursal_id')) {
            $query->where('sucursal_id', (int) $sucursalId);
        }

        if ($condicion = trim((string) $request->query('condicion', ''))) {
            if (in_array($condicion, ['nuevo', 'usado'], true)) {
                $query->where('condicion', $condicion);
            }
        }

        if ($minPrecio = $request->query('min_precio')) {
            $query->where('precio_venta', '>=', (float) $minPrecio);
        }

        if ($maxPrecio = $request->query('max_precio')) {
            $query->where('precio_venta', '<=', (float) $maxPrecio);
        }

        $sort = $request->query('sort', 'recientes');
        if ($sort === 'precio_asc') {
            $query->orderBy('precio_venta', 'asc');
        } elseif ($sort === 'precio_desc') {
            $query->orderBy('precio_venta', 'desc');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $paginator = $query->paginate($this->perPage($request, 12));

        $items = $paginator->getCollection()->map(function (MotoUnidad $unidad) use ($rate) {
            $moto = $unidad->moto;
            $precioUsd = (float) $unidad->precio_venta;
            $inicial30 = round($precioUsd * 0.30, 2);
            $cuotaSemanalDesde = round(max(0, $precioUsd - $inicial30) / 48, 2);

            return [
                'id' => $unidad->id,
                'moto_id' => $unidad->moto_id,
                'marca' => $moto?->marca,
                'modelo' => $moto?->modelo,
                'titulo' => $moto?->titulo ?? trim(($moto?->marca ?? '') . ' ' . ($moto?->modelo ?? '')),
                'anio' => $moto?->anio,
                'cilindrada' => $moto?->cilindrada,
                'tipo' => $moto?->tipo,
                'color' => $unidad->color_especifico ?: $moto?->color_principal,
                'condicion' => $unidad->condicion,
                'kilometraje' => (int) $unidad->kilometraje,
                'precio_venta_usd' => $precioUsd,
                'precio_venta_bs' => $this->toBolivares($precioUsd, $rate),
                'cuota_semanal_desde_usd' => $cuotaSemanalDesde,
                'foto_principal_url' => $unidad->fotoPrincipal?->url,
                'sucursal' => $unidad->sucursal ? [
                    'id' => $unidad->sucursal->id,
                    'nombre' => $unidad->sucursal->nombre,
                    'direccion' => $unidad->sucursal->direccion,
                    'telefono' => $unidad->sucursal->telefono,
                ] : null,
                'empresa' => $unidad->empresa ? [
                    'id' => $unidad->empresa->id,
                    'nombre' => $unidad->empresa->razon_social,
                ] : null,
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
            'facets' => [
                'marcas' => $marcas,
                'tipos' => $tipos,
                'sucursales' => $sucursales,
            ],
            'tasa_bcv' => $rate ? [
                'usd_rate' => (float) $rate->usd_rate,
                'eur_rate' => $rate->eur_rate ? (float) $rate->eur_rate : null,
                'date' => $rate->date?->toDateString(),
                'source' => $rate->source,
            ] : null,
        ]);
    }

    public function show(Request $request, int $unidadId, ZonaFinanciamientoService $zonaService): JsonResponse
    {
        $rate = $this->latestExchangeRate();

        $unidad = MotoUnidad::withoutGlobalScope('multitenancy')
            ->with(['moto', 'fotos', 'sucursal', 'empresa'])
            ->where('estado', 'disponible')
            ->whereHas('moto', fn ($q) => $q->where('activo', true))
            ->findOrFail($unidadId);

        $moto = $unidad->moto;
        $precioUsd = (float) $unidad->precio_venta;

        return response()->json([
            'data' => [
                'id' => $unidad->id,
                'moto_id' => $unidad->moto_id,
                'marca' => $moto?->marca,
                'modelo' => $moto?->modelo,
                'titulo' => $moto?->titulo ?? trim(($moto?->marca ?? '') . ' ' . ($moto?->modelo ?? '')),
                'anio' => $moto?->anio,
                'cilindrada' => $moto?->cilindrada,
                'tipo' => $moto?->tipo,
                'descripcion' => $moto?->descripcion,
                'color' => $unidad->color_especifico ?: $moto?->color_principal,
                'condicion' => $unidad->condicion,
                'kilometraje' => (int) $unidad->kilometraje,
                'precio_venta_usd' => $precioUsd,
                'precio_venta_bs' => $this->toBolivares($precioUsd, $rate),
                'fotos' => $unidad->fotos->map(fn ($foto) => [
                    'id' => $foto->id,
                    'url' => $foto->url,
                    'descripcion' => $foto->descripcion,
                ])->values(),
                'sucursal' => $unidad->sucursal ? [
                    'id' => $unidad->sucursal->id,
                    'nombre' => $unidad->sucursal->nombre,
                    'direccion' => $unidad->sucursal->direccion,
                    'telefono' => $unidad->sucursal->telefono,
                ] : null,
                'empresa' => $unidad->empresa ? [
                    'id' => $unidad->empresa->id,
                    'nombre' => $unidad->empresa->razon_social,
                    'telefono' => $unidad->empresa->telefono,
                    'whatsapp_phone' => $unidad->empresa->whatsapp_phone,
                ] : null,
                'tasa_bcv' => $rate ? [
                    'usd_rate' => (float) $rate->usd_rate,
                    'eur_rate' => $rate->eur_rate ? (float) $rate->eur_rate : null,
                    'date' => $rate->date?->toDateString(),
                    'source' => $rate->source,
                ] : null,
                'opciones_financiamiento' => $this->resolveFinancingPolicy($request, $zonaService),
            ],
        ]);
    }

    public function simular(
        Request $request,
        ContratoFinancingService $financingService,
        ZonaFinanciamientoService $zonaService
    ): JsonResponse {
        $validated = $request->validate([
            'moto_unidad_id' => ['required', 'integer'],
            'cuota_inicial' => ['required', 'numeric', 'min:0'],
            'plazo_semanas' => ['required', 'integer', 'min:1', 'max:240'],
            'frecuencia_pago' => ['required', 'in:semanal,quincenal,mensual'],
            'dia_pago_mensual' => ['nullable', 'integer', 'min:1', 'max:31'],
            'fecha_inicio' => ['nullable', 'date'],
            'estado_id' => ['nullable', 'integer', 'exists:estados,id'],
        ]);

        $unidad = MotoUnidad::withoutGlobalScope('multitenancy')
            ->where('estado', 'disponible')
            ->whereHas('moto', fn ($q) => $q->where('activo', true))
            ->findOrFail((int) $validated['moto_unidad_id']);

        $rate = $this->latestExchangeRate();
        $tasaBcv = $rate?->usd_rate ? (float) $rate->usd_rate : null;

        $authUser = auth('sanctum')->user();
        $hasZoneContext = $authUser?->cliente_id !== null || !empty($validated['estado_id']);
        $policy = $hasZoneContext
            ? ($authUser?->cliente_id
                ? $zonaService->getPolicyForCliente($authUser->cliente()->withoutGlobalScopes()->with('estado')->first())
                : $zonaService->getPolicyForEstadoId((int) $validated['estado_id']))
            : null;

        $isConInicial = (float) $validated['cuota_inicial'] > 0.01;
        $redondearEntero = $isConInicial && (bool) ($policy['permite_con_inicial'] ?? false);

        $simulacion = $financingService->simular(
            (float) $unidad->precio_venta,
            (float) $validated['cuota_inicial'],
            (int) $validated['plazo_semanas'],
            $validated['frecuencia_pago'],
            0.0,
            $validated['fecha_inicio'] ?? now()->toDateString(),
            (int) ($validated['dia_pago_mensual'] ?? 5),
            $tasaBcv,
            $redondearEntero
        );

        return response()->json([
            'data' => $simulacion,
        ]);
    }

    private function resolveFinancingPolicy(Request $request, ZonaFinanciamientoService $zonaService): array
    {
        $authUser = auth('sanctum')->user();
        if ($authUser && $authUser->cliente_id) {
            $cliente = $authUser->cliente()->withoutGlobalScopes()->with('estado')->first();
            if ($cliente) {
                return $zonaService->getPolicyForCliente($cliente);
            }
        }

        $estadoId = $request->query('estado_id');
        if ($estadoId) {
            return $zonaService->getPolicyForEstadoId((int) $estadoId);
        }

        return $zonaService->getPolicyForZona(ZonaFinanciamientoService::ZONA_INTERIOR);
    }
}
