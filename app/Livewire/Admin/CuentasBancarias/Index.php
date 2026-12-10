<?php

namespace App\Livewire\Admin\CuentasBancarias;

use App\Models\CuentaBancaria;
use App\Models\Empresa;
use App\Models\Sucursal;
use App\Traits\HasDynamicLayout;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use HasDynamicLayout, WithPagination;

    public string $search = '';
    public string $metodoFilter = '';

    // Modal state
    public bool $showModal = false;
    public ?int $editingId = null;

    // Form fields
    public $empresa_id = '';
    public $sucursal_id = '';
    public string $metodo_pago = 'pago_movil';
    public string $banco = '';
    public string $codigo_banco = '';
    public string $titular = '';
    public string $rif = '';
    public string $telefono = '';
    public string $numero_cuenta = '';
    public string $tipo_cuenta = 'Corriente';
    public bool $activo = true;
    public string $notas = '';

    public $empresas;
    public $sucursales = [];

    protected $paginationTheme = 'bootstrap';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('access pagos'), 403);

        $this->empresas = Empresa::forUser()->where('status', true)->get();
        if ($this->empresas->count() === 1) {
            $this->empresa_id = $this->empresas->first()->id;
            $this->loadSucursales();
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedMetodoFilter(): void
    {
        $this->resetPage();
    }

    public function updatedEmpresaId(): void
    {
        $this->sucursal_id = '';
        $this->loadSucursales();
    }

    private function loadSucursales(): void
    {
        $this->sucursales = $this->empresa_id
            ? Sucursal::where('empresa_id', $this->empresa_id)->where('status', true)->get()
            : collect();
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->metodo_pago = 'pago_movil';
        $this->banco = '';
        $this->codigo_banco = '';
        $this->titular = '';
        $this->rif = '';
        $this->telefono = '';
        $this->numero_cuenta = '';
        $this->tipo_cuenta = 'Corriente';
        $this->activo = true;
        $this->notas = '';

        if (!$this->empresa_id && $this->empresas->count() > 0) {
            $first = $this->empresas->first();
            $this->empresa_id = $first->id;
            $this->titular = $first->razon_social ?? '';
            $this->rif = $first->documento ?? '';
            $this->loadSucursales();
        }

        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $cuenta = CuentaBancaria::findOrFail($id);

        $this->editingId = $cuenta->id;
        $this->empresa_id = $cuenta->empresa_id;
        $this->loadSucursales();
        $this->sucursal_id = $cuenta->sucursal_id ?? '';
        $this->metodo_pago = $cuenta->metodo_pago;
        $this->banco = $cuenta->banco;
        $this->codigo_banco = $cuenta->codigo_banco ?? '';
        $this->titular = $cuenta->titular;
        $this->rif = $cuenta->rif;
        $this->telefono = $cuenta->telefono ?? '';
        $this->numero_cuenta = $cuenta->numero_cuenta ?? '';
        $this->tipo_cuenta = $cuenta->tipo_cuenta ?? 'Corriente';
        $this->activo = (bool) $cuenta->activo;
        $this->notas = $cuenta->notas ?? '';

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        $rules = [
            'empresa_id' => 'required|exists:empresas,id',
            'sucursal_id' => 'nullable|exists:sucursales,id',
            'metodo_pago' => 'required|in:pago_movil,transferencia',
            'banco' => 'required|string|max:120',
            'codigo_banco' => 'nullable|string|max:10',
            'titular' => 'required|string|max:160',
            'rif' => 'required|string|max:30',
            'telefono' => $this->metodo_pago === 'pago_movil' ? 'required|string|max:30' : 'nullable|string|max:30',
            'numero_cuenta' => $this->metodo_pago === 'transferencia' ? 'required|string|max:40' : 'nullable|string|max:40',
            'tipo_cuenta' => 'nullable|string|max:30',
            'activo' => 'boolean',
            'notas' => 'nullable|string|max:255',
        ];

        $this->validate($rules);

        $payload = [
            'empresa_id' => $this->empresa_id,
            'sucursal_id' => $this->sucursal_id ?: null,
            'metodo_pago' => $this->metodo_pago,
            'banco' => trim($this->banco),
            'codigo_banco' => trim($this->codigo_banco) ?: null,
            'titular' => trim($this->titular),
            'rif' => strtoupper(trim($this->rif)),
            'telefono' => $this->metodo_pago === 'pago_movil' ? trim($this->telefono) : null,
            'numero_cuenta' => $this->metodo_pago === 'transferencia' ? trim($this->numero_cuenta) : null,
            'tipo_cuenta' => $this->metodo_pago === 'transferencia' ? (trim($this->tipo_cuenta) ?: 'Corriente') : null,
            'activo' => $this->activo,
            'notas' => trim($this->notas) ?: null,
        ];

        if ($this->editingId) {
            $cuenta = CuentaBancaria::findOrFail($this->editingId);
            $cuenta->update($payload);
            session()->flash('message', 'Cuenta bancaria actualizada correctamente.');
        } else {
            CuentaBancaria::create($payload);
            session()->flash('message', 'Cuenta bancaria registrada correctamente.');
        }

        $this->showModal = false;
    }

    public function toggleActivo(int $id): void
    {
        $cuenta = CuentaBancaria::findOrFail($id);
        $cuenta->update(['activo' => !$cuenta->activo]);
        session()->flash('message', 'Estado de la cuenta actualizado.');
    }

    public function delete(int $id): void
    {
        $cuenta = CuentaBancaria::findOrFail($id);
        $cuenta->delete();
        session()->flash('message', 'Cuenta bancaria eliminada correctamente.');
    }

    public function render()
    {
        $query = CuentaBancaria::with(['empresa', 'sucursal'])
            ->when($this->search, function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('banco', 'like', $term)
                        ->orWhere('titular', 'like', $term)
                        ->orWhere('rif', 'like', $term)
                        ->orWhere('telefono', 'like', $term)
                        ->orWhere('numero_cuenta', 'like', $term);
                });
            })
            ->when($this->metodoFilter, fn ($q) => $q->where('metodo_pago', $this->metodoFilter))
            ->orderByDesc('activo')
            ->orderBy('metodo_pago')
            ->orderBy('banco');

        $cuentas = $query->paginate(12);

        $stats = [
            'total' => CuentaBancaria::count(),
            'activas' => CuentaBancaria::where('activo', true)->count(),
            'pago_movil' => CuentaBancaria::where('metodo_pago', 'pago_movil')->where('activo', true)->count(),
            'transferencia' => CuentaBancaria::where('metodo_pago', 'transferencia')->where('activo', true)->count(),
        ];

        return view('livewire.admin.cuentas-bancarias.index', [
            'cuentas' => $cuentas,
            'stats' => $stats,
        ])->layout($this->getLayout());
    }
}
