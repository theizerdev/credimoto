<div>
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ri ri-checkbox-circle-line me-1"></i>
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 text-muted">Total Cuentas</p>
                            <h4 class="mb-0">{{ $stats['total'] }}</h4>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ri ri-bank-line ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 text-muted">Activas en App</p>
                            <h4 class="mb-0">{{ $stats['activas'] }}</h4>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="ri ri-shield-check-line ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 text-muted">Pago Móvil</p>
                            <h4 class="mb-0">{{ $stats['pago_movil'] }}</h4>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ri ri-smartphone-line ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 text-muted">Transferencias</p>
                            <h4 class="mb-0">{{ $stats['transferencia'] }}</h4>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ri ri-arrow-left-right-line ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card">
        <div class="card-header border-bottom">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="card-title mb-0">Cuentas Bancarias de la Empresa</h5>
                    <small class="text-muted">Datos mostrados a los clientes en la app móvil para realizar Pago Móvil y Transferencias.</small>
                </div>
                <button type="button" class="btn btn-primary" wire:click="openCreate">
                    <i class="ri ri-add-line me-1"></i> Nueva Cuenta
                </button>
            </div>

            <div class="row g-3 mt-3">
                <div class="col-md-6">
                    <div class="input-group input-group-merge">
                        <span class="input-group-text"><i class="ri ri-search-line"></i></span>
                        <input type="text" class="form-control" wire:model.live.debounce.300ms="search"
                               placeholder="Buscar por banco, titular, RIF, teléfono o cuenta...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" wire:model.live="metodoFilter">
                        <option value="">Todos los métodos</option>
                        <option value="pago_movil">Pago Móvil</option>
                        <option value="transferencia">Transferencia</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Método</th>
                        <th>Banco</th>
                        <th>Titular / RIF</th>
                        <th>Datos de Pago</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($cuentas as $cuenta)
                        <tr>
                            <td>
                                @if ($cuenta->metodo_pago === 'pago_movil')
                                    <span class="badge bg-label-info">
                                        <i class="ri ri-smartphone-line me-1"></i> Pago Móvil
                                    </span>
                                @else
                                    <span class="badge bg-label-warning">
                                        <i class="ri ri-arrow-left-right-line me-1"></i> Transferencia
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $cuenta->banco }}</div>
                                @if ($cuenta->codigo_banco)
                                    <small class="text-muted">Cód: {{ $cuenta->codigo_banco }}</small>
                                @endif
                            </td>
                            <td>
                                <div class="fw-medium">{{ $cuenta->titular }}</div>
                                <small class="text-muted">{{ $cuenta->rif }}</small>
                            </td>
                            <td>
                                @if ($cuenta->metodo_pago === 'pago_movil')
                                    <span class="fw-semibold">{{ $cuenta->telefono }}</span>
                                @else
                                    <div class="fw-semibold">{{ $cuenta->numero_cuenta }}</div>
                                    <small class="text-muted">{{ $cuenta->tipo_cuenta ?? 'Corriente' }}</small>
                                @endif
                            </td>
                            <td>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox"
                                           {{ $cuenta->activo ? 'checked' : '' }}
                                           wire:click="toggleActivo({{ $cuenta->id }})">
                                    <label class="form-check-label">
                                        {{ $cuenta->activo ? 'Activa' : 'Inactiva' }}
                                    </label>
                                </div>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-pill"
                                        wire:click="openEdit({{ $cuenta->id }})" title="Editar">
                                    <i class="ri ri-edit-line"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-text-danger rounded-pill"
                                        wire:click="delete({{ $cuenta->id }})"
                                        wire:confirm="¿Eliminar esta cuenta bancaria?" title="Eliminar">
                                    <i class="ri ri-delete-bin-line"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="ri ri-bank-line ri-36px d-block mb-2"></i>
                                No hay cuentas bancarias registradas. Haz clic en <strong>Nueva Cuenta</strong> para agregar una.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($cuentas->hasPages())
            <div class="card-footer">
                {{ $cuentas->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Crear / Editar -->
    @if ($showModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.45);">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ri ri-bank-card-line me-1"></i>
                            {{ $editingId ? 'Editar Cuenta Bancaria' : 'Nueva Cuenta Bancaria' }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                    </div>
                    <form wire:submit.prevent="save">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Empresa <span class="text-danger">*</span></label>
                                    <select class="form-select @error('empresa_id') is-invalid @enderror" wire:model.live="empresa_id">
                                        <option value="">Seleccione...</option>
                                        @foreach ($empresas as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->razon_social }}</option>
                                        @endforeach
                                    </select>
                                    @error('empresa_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Método de Pago <span class="text-danger">*</span></label>
                                    <select class="form-select @error('metodo_pago') is-invalid @enderror" wire:model.live="metodo_pago">
                                        <option value="pago_movil">Pago Móvil</option>
                                        <option value="transferencia">Transferencia</option>
                                    </select>
                                    @error('metodo_pago') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-8">
                                    <label class="form-label">Banco <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('banco') is-invalid @enderror"
                                           wire:model="banco" placeholder="Ej: Banesco, Mercantil, Banco de Venezuela">
                                    @error('banco') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Código Banco</label>
                                    <input type="text" class="form-control @error('codigo_banco') is-invalid @enderror"
                                           wire:model="codigo_banco" placeholder="Ej: 0134">
                                    @error('codigo_banco') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-7">
                                    <label class="form-label">Titular / Razón Social <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('titular') is-invalid @enderror"
                                           wire:model="titular" placeholder="Ej: Inversiones Danger 3000 C.A.">
                                    @error('titular') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label">RIF / Cédula <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('rif') is-invalid @enderror"
                                           wire:model="rif" placeholder="Ej: J-40158380-6">
                                    @error('rif') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                @if ($metodo_pago === 'pago_movil')
                                    <div class="col-md-6">
                                        <label class="form-label">Teléfono Pago Móvil <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('telefono') is-invalid @enderror"
                                               wire:model="telefono" placeholder="Ej: 0412-245-1222">
                                        @error('telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                @else
                                    <div class="col-md-8">
                                        <label class="form-label">Número de Cuenta (20 dígitos) <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('numero_cuenta') is-invalid @enderror"
                                               wire:model="numero_cuenta" placeholder="0134-0000-00-0000000000">
                                        @error('numero_cuenta') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Tipo de Cuenta</label>
                                        <select class="form-select" wire:model="tipo_cuenta">
                                            <option value="Corriente">Corriente</option>
                                            <option value="Ahorro">Ahorro</option>
                                        </select>
                                    </div>
                                @endif

                                <div class="col-12">
                                    <label class="form-label">Nota para el cliente (opcional)</label>
                                    <input type="text" class="form-control @error('notas') is-invalid @enderror"
                                           wire:model="notas" placeholder="Ej: Confirmación rápida / Puede demorar hasta 48 hrs">
                                    @error('notas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="cuentaActiva" wire:model="activo">
                                        <label class="form-check-label" for="cuentaActiva">Cuenta activa y visible en la app móvil</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-label-secondary" wire:click="closeModal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="ri ri-save-line me-1"></i>
                                {{ $editingId ? 'Guardar Cambios' : 'Registrar Cuenta' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
