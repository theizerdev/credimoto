<div class="unit-inventory-page">
    @php
        $estadoClases = [
            'disponible' => 'bg-label-success',
            'reservado' => 'bg-label-warning',
            'vendido' => 'bg-label-info',
            'mantenimiento' => 'bg-label-danger',
            'baja' => 'bg-label-secondary',
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('admin.inventario.unidades.index') }}">Inventario de unidades</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.inventario.unidades.show', $unidad->id) }}">{{ $unidad->moto->titulo ?? 'Unidad' }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Editar</li>
                </ol>
            </nav>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h4 class="mb-0">Editar unidad</h4>
                <span class="badge {{ $estadoClases[$unidad->estado] ?? 'bg-label-primary' }}">{{ ucfirst($unidad->estado) }}</span>
            </div>
            <p class="text-muted mb-0">{{ $unidad->moto->titulo ?? 'Motocicleta' }} · VIN {{ $unidad->vin ?: 'Sin registrar' }}</p>
        </div>
        <a href="{{ route('admin.inventario.unidades.show', $unidad->id) }}" class="btn btn-label-secondary">
            <i class="ri ri-arrow-left-line me-1"></i> Volver al detalle
        </a>
    </div>

    <form wire:submit="save">
        @if($errors->any())
            <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                <i class="ri ri-error-warning-line ri-20px mt-1"></i>
                <div>Hay {{ $errors->count() }} campo(s) por revisar. Corrige los datos señalados antes de guardar.</div>
            </div>
        @endif

        @include('livewire.admin.inventario.unidades.partials.form-fields', [
            'modoEdicion' => true,
            'fotosGuardadas' => $fotosGuardadas,
        ])

        <div class="card unit-form-actions mt-4">
            <div class="card-body d-flex justify-content-between align-items-center gap-3">
                <span class="small text-muted"><i class="ri ri-history-line me-1"></i>Los cambios se aplicarán a esta unidad.</span>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.inventario.unidades.show', $unidad->id) }}" class="btn btn-label-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save"><i class="ri ri-save-line me-1"></i> Guardar cambios</span>
                        <span wire:loading wire:target="save"><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Guardando...</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
