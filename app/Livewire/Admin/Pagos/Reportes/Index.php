<?php

namespace App\Livewire\Admin\Pagos\Reportes;

use App\Models\Caja;
use App\Models\PagoReporte;
use App\Services\PagoReporteService;
use App\Traits\HasDynamicLayout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, HasDynamicLayout;

    public string $search = '';
    public string $estado = 'pendiente';
    public int $perPage = 15;

    public bool $showReviewModal = false;
    public bool $showRejectModal = false;
    public ?int $selectedReporteId = null;
    public string $observacionesAprobacion = '';
    public string $motivoRechazo = '';
    public ?int $cajaAbiertaId = null;
    public ?string $cajaAbiertaLabel = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'estado' => ['except' => 'pendiente'],
        'perPage' => ['except' => 15],
    ];

    public function mount(): void
    {
        abort_unless(Auth::user()->can('access pagos'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedEstado(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function setEstado(string $estado): void
    {
        $this->estado = in_array($estado, ['pendiente', 'aprobado', 'rechazado', 'todos'], true)
            ? $estado
            : 'pendiente';
        $this->resetPage();
    }

    public function openReviewModal(int $id): void
    {
        $reporte = PagoReporte::findOrFail($id);

        $this->selectedReporteId = $reporte->id;
        $this->observacionesAprobacion = '';
        $this->showRejectModal = false;
        $this->showReviewModal = true;

        $caja = Caja::withoutGlobalScope('multitenancy')
            ->where('empresa_id', $reporte->empresa_id)
            ->where('estado', 'abierta')
            ->when($reporte->sucursal_id, fn ($q) => $q->where('sucursal_id', $reporte->sucursal_id))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first();

        if (!$caja) {
            $caja = Caja::withoutGlobalScope('multitenancy')
                ->where('empresa_id', $reporte->empresa_id)
                ->where('estado', 'abierta')
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->first();
        }

        $this->cajaAbiertaId = $caja?->id;
        $this->cajaAbiertaLabel = $caja
            ? "Caja #{$caja->numero_corte} ({$caja->fecha?->format('d/m/Y')})"
            : null;
    }

    public function openRejectModal(int $id): void
    {
        $reporte = PagoReporte::findOrFail($id);

        $this->selectedReporteId = $reporte->id;
        $this->motivoRechazo = '';
        $this->resetValidation('motivoRechazo');
        $this->showReviewModal = false;
        $this->showRejectModal = true;
    }

    public function closeModals(): void
    {
        $this->reset([
            'showReviewModal',
            'showRejectModal',
            'selectedReporteId',
            'observacionesAprobacion',
            'motivoRechazo',
            'cajaAbiertaId',
            'cajaAbiertaLabel',
        ]);
        $this->resetValidation();
    }

    public function setQuickReason(string $reason): void
    {
        $this->motivoRechazo = $reason;
    }

    public function aprobar(PagoReporteService $service): void
    {
        abort_unless(Auth::user()->can('create pagos') || Auth::user()->can('edit pagos'), 403);

        if (!$this->selectedReporteId) {
            return;
        }

        $reporte = PagoReporte::findOrFail($this->selectedReporteId);

        try {
            $pago = $service->aprobar(
                $reporte,
                Auth::user(),
                $this->cajaAbiertaId,
                $this->observacionesAprobacion
            );

            $this->closeModals();
            session()->flash('message', "Reporte aprobado correctamente. Se generó el recibo {$pago->numero_completo}.");
        } catch (ValidationException $e) {
            $this->closeModals();
            session()->flash('error', collect($e->errors())->flatten()->first() ?: 'No se pudo aprobar el reporte.');
        }
    }

    public function rechazar(PagoReporteService $service): void
    {
        abort_unless(Auth::user()->can('create pagos') || Auth::user()->can('edit pagos'), 403);

        $this->validate([
            'motivoRechazo' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'motivoRechazo.required' => 'Debes indicar el motivo del rechazo para notificar al cliente.',
            'motivoRechazo.min' => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        if (!$this->selectedReporteId) {
            return;
        }

        $reporte = PagoReporte::findOrFail($this->selectedReporteId);

        try {
            $service->rechazar($reporte, Auth::user(), $this->motivoRechazo);
            $this->closeModals();
            session()->flash('message', 'Reporte rechazado y cliente notificado correctamente.');
        } catch (ValidationException $e) {
            $this->closeModals();
            session()->flash('error', collect($e->errors())->flatten()->first() ?: 'No se pudo rechazar el reporte.');
        }
    }

    public function render()
    {
        $search = trim($this->search);

        $query = PagoReporte::query()
            ->with([
                'cliente' => fn ($q) => $q->withoutGlobalScopes(),
                'contrato' => fn ($q) => $q->withoutGlobalScopes(),
                'planPago' => fn ($q) => $q->withoutGlobalScopes(),
                'pago' => fn ($q) => $q->withoutGlobalScopes(),
                'revisor',
            ])
            ->when($this->estado !== 'todos' && $this->estado !== '', function ($q) {
                $q->where('estado', $this->estado);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('referencia', 'like', '%' . $search . '%')
                        ->orWhere('banco_origen', 'like', '%' . $search . '%')
                        ->orWhereHas('cliente', function ($cq) use ($search) {
                            $cq->withoutGlobalScopes()
                                ->where('nombre', 'like', '%' . $search . '%')
                                ->orWhere('apellido', 'like', '%' . $search . '%')
                                ->orWhere('documento', 'like', '%' . $search . '%');
                        })
                        ->orWhereHas('contrato', function ($ctq) use ($search) {
                            $ctq->withoutGlobalScopes()
                                ->where('numero_contrato', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $reportes = $query->paginate($this->perPage);

        $pendientes = PagoReporte::where('estado', PagoReporte::ESTADO_PENDIENTE)->count();
        $montoPendienteUsd = (float) PagoReporte::where('estado', PagoReporte::ESTADO_PENDIENTE)->sum('monto_usd');
        $aprobados = PagoReporte::where('estado', PagoReporte::ESTADO_APROBADO)->count();
        $rechazados = PagoReporte::where('estado', PagoReporte::ESTADO_RECHAZADO)->count();

        $selectedReporte = $this->selectedReporteId
            ? PagoReporte::with([
                'cliente' => fn ($q) => $q->withoutGlobalScopes(),
                'contrato' => fn ($q) => $q->withoutGlobalScopes(),
                'planPago' => fn ($q) => $q->withoutGlobalScopes(),
                'pago' => fn ($q) => $q->withoutGlobalScopes(),
            ])->find($this->selectedReporteId)
            : null;

        return view('livewire.admin.pagos.reportes.index', [
            'reportes' => $reportes,
            'pendientes' => $pendientes,
            'montoPendienteUsd' => $montoPendienteUsd,
            'aprobados' => $aprobados,
            'rechazados' => $rechazados,
            'selectedReporte' => $selectedReporte,
        ])->layout($this->getLayout(), [
            'title' => 'Pagos Reportados (App Clientes)',
        ]);
    }
}
