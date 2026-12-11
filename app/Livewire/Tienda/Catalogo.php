<?php

namespace App\Livewire\Tienda;

use App\Models\ExchangeRate;
use App\Models\MotoUnidad;
use App\Services\ContratoFinancingService;
use Livewire\Component;
use Livewire\WithPagination;

class Catalogo extends Component
{
    use WithPagination;

    public string $q = '';
    public string $marca = '';
    public string $tipo = '';
    public string $sort = 'recientes';

    // Detail & Simulator Modal
    public ?int $selectedUnidadId = null;
    public float $simInicial = 0;
    public string $simFrecuencia = 'semanal';
    public int $simPlazoSemanas = 48;
    public array $simulacion = [];

    protected $paginationTheme = 'bootstrap';

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedMarca(): void
    {
        $this->resetPage();
    }

    public function updatedTipo(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function selectMarca(string $marca): void
    {
        $this->marca = $this->marca === $marca ? '' : $marca;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['q', 'marca', 'tipo']);
        $this->sort = 'recientes';
        $this->resetPage();
    }

    public function openDetalle(int $unidadId): void
    {
        $unidad = MotoUnidad::withoutGlobalScopes()
            ->with(['moto', 'fotos', 'sucursal'])
            ->where('estado', 'disponible')
            ->find($unidadId);

        if (!$unidad) {
            return;
        }

        $this->selectedUnidadId = $unidad->id;
        $precio = (float) $unidad->precio_venta;
        $this->simInicial = round($precio * 0.30, 2);
        $this->simFrecuencia = 'semanal';
        $this->simPlazoSemanas = 48;
        $this->recalculateSimulation($unidad);
    }

    public function closeDetalle(): void
    {
        $this->selectedUnidadId = null;
        $this->simulacion = [];
    }

    public function updatedSimInicial(): void
    {
        $this->refreshSimulation();
    }

    public function updatedSimFrecuencia(): void
    {
        $this->refreshSimulation();
    }

    public function updatedSimPlazoSemanas(): void
    {
        $this->refreshSimulation();
    }

    private function refreshSimulation(): void
    {
        if (!$this->selectedUnidadId) {
            return;
        }

        $unidad = MotoUnidad::withoutGlobalScopes()->find($this->selectedUnidadId);
        if ($unidad) {
            $this->recalculateSimulation($unidad);
        }
    }

    private function recalculateSimulation(MotoUnidad $unidad): void
    {
        $precio = (float) $unidad->precio_venta;
        $inicial = max(0, min((float) $this->simInicial, max(0, $precio - 1)));
        $plazo = max(4, min(104, (int) $this->simPlazoSemanas));

        $service = app(ContratoFinancingService::class);
        $this->simulacion = $service->simular(
            precioVenta: $precio,
            cuotaInicial: $inicial,
            plazoSemanas: $plazo,
            frecuenciaPago: in_array($this->simFrecuencia, ['semanal', 'quincenal', 'mensual'], true)
                ? $this->simFrecuencia
                : 'semanal',
            tasaInteresAnual: 0.0,
            fechaInicio: now()->toDateString(),
            diaPagoMensual: 5,
        );
    }

    public function render()
    {
        $rate = ExchangeRate::latest('date')->latest('id')->first();
        $usdRate = $rate?->usd_rate ? (float) $rate->usd_rate : null;

        $baseQuery = MotoUnidad::withoutGlobalScopes()
            ->with(['moto', 'fotos', 'sucursal'])
            ->where('estado', 'disponible')
            ->whereHas('moto', fn ($q) => $q->where('activo', true));

        $marcas = (clone $baseQuery)
            ->get()
            ->pluck('moto.marca')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $tipos = (clone $baseQuery)
            ->get()
            ->pluck('moto.tipo')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $query = clone $baseQuery;

        if (trim($this->q) !== '') {
            $term = '%' . trim($this->q) . '%';
            $query->where(function ($sub) use ($term) {
                $sub->where('color_especifico', 'like', $term)
                    ->orWhereHas('moto', function ($mq) use ($term) {
                        $mq->where('marca', 'like', $term)
                            ->orWhere('modelo', 'like', $term)
                            ->orWhere('tipo', 'like', $term)
                            ->orWhere('cilindrada', 'like', $term)
                            ->orWhere('anio', 'like', $term);
                    });
            });
        }

        if ($this->marca !== '') {
            $query->whereHas('moto', fn ($mq) => $mq->where('marca', $this->marca));
        }

        if ($this->tipo !== '') {
            $query->whereHas('moto', fn ($mq) => $mq->where('tipo', $this->tipo));
        }

        match ($this->sort) {
            'precio_asc' => $query->orderBy('precio_venta', 'asc'),
            'precio_desc' => $query->orderBy('precio_venta', 'desc'),
            default => $query->orderByDesc('id'),
        };

        $unidades = $query->paginate(12);

        $selectedUnidad = $this->selectedUnidadId
            ? MotoUnidad::withoutGlobalScopes()
                ->with(['moto', 'fotos', 'sucursal'])
                ->find($this->selectedUnidadId)
            : null;

        return view('livewire.tienda.catalogo', [
            'unidades' => $unidades,
            'marcas' => $marcas,
            'tipos' => $tipos,
            'usdRate' => $usdRate,
            'selectedUnidad' => $selectedUnidad,
        ])->layout('components.layouts.tienda', [
            'title' => 'Tienda de Motos · Inversiones Danger 3000 C.A.',
        ]);
    }
}
