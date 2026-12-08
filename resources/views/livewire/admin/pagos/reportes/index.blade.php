<div>
    @if(session()->has('message'))
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2" role="alert">
            <i class="ri ri-checkbox-circle-line ri-20px"></i>
            <div>{{ session('message') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if(session()->has('error'))
        <div class="alert alert-danger alert-dismissible d-flex align-items-center gap-2" role="alert">
            <i class="ri ri-error-warning-line ri-20px"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.pagos.index') }}">Registro de Pagos</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Pagos Reportados</li>
                </ol>
            </nav>
            <h4 class="mb-1">Pagos Reportados (App Clientes)</h4>
            <p class="text-muted mb-0">Verifica los comprobantes enviados por tus clientes y aprueba o rechaza su aplicación a cuotas.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.pagos.index') }}" class="btn btn-label-secondary">
                <i class="ri ri-arrow-left-line me-1"></i> Ir a Registro de Pagos
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <p class="text-muted mb-1">Pendientes por revisar</p>
                        <h4 class="mb-0">{{ number_format($pendientes) }}</h4>
                    </div>
                    <span class="avatar">
                        <span class="avatar-initial rounded bg-label-warning">
                            <i class="ri ri-time-line ri-24px"></i>
                        </span>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <p class="text-muted mb-1">Monto pendiente (USD)</p>
                        <h4 class="mb-0">${{ number_format($montoPendienteUsd, 2) }}</h4>
                    </div>
                    <span class="avatar">
                        <span class="avatar-initial rounded bg-label-primary">
                            <i class="ri ri-money-dollar-circle-line ri-24px"></i>
                        </span>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <p class="text-muted mb-1">Aprobados</p>
                        <h4 class="mb-0">{{ number_format($aprobados) }}</h4>
                    </div>
                    <span class="avatar">
                        <span class="avatar-initial rounded bg-label-success">
                            <i class="ri ri-checkbox-circle-line ri-24px"></i>
                        </span>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <p class="text-muted mb-1">Rechazados</p>
                        <h4 class="mb-0">{{ number_format($rechazados) }}</h4>
                    </div>
                    <span class="avatar">
                        <span class="avatar-initial rounded bg-label-danger">
                            <i class="ri ri-close-circle-line ri-24px"></i>
                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header border-bottom">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap gap-2">
                    @foreach([
                        'pendiente' => ['label' => 'Pendientes', 'count' => $pendientes, 'badge' => 'bg-warning text-dark'],
                        'aprobado' => ['label' => 'Aprobados', 'count' => $aprobados, 'badge' => 'bg-success'],
                        'rechazado' => ['label' => 'Rechazados', 'count' => $rechazados, 'badge' => 'bg-danger'],
                        'todos' => ['label' => 'Todos', 'count' => null, 'badge' => ''],
                    ] as $key => $tab)
                        <button type="button"
                                wire:click="setEstado('{{ $key }}')"
                                class="btn btn-sm {{ $estado === $key ? 'btn-primary' : 'btn-label-secondary' }}">
                            {{ $tab['label'] }}
                            @if(!is_null($tab['count']))
                                <span class="badge {{ $tab['badge'] }} ms-1">{{ $tab['count'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <div class="input-group input-group-sm" style="width: 280px;">
                        <span class="input-group-text"><i class="ri ri-search-line"></i></span>
                        <input type="search" class="form-control" placeholder="Referencia, cliente, cédula, contrato..."
                               wire:model.live.debounce.300ms="search">
                    </div>
                    <select class="form-select form-select-sm w-auto" wire:model.live.number="perPage">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card-datatable table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Fecha Pago</th>
                        <th>Cliente / Contrato</th>
                        <th>Método / Referencia</th>
                        <th>Monto</th>
                        <th>Comprobante</th>
                        <th>Estado</th>
                        <th class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reportes as $reporte)
                        @php
                            $estadoClases = [
                                'pendiente' => 'bg-label-warning',
                                'aprobado' => 'bg-label-success',
                                'rechazado' => 'bg-label-danger',
                            ];
                        @endphp
                        <tr wire:key="reporte-{{ $reporte->id }}">
                            <td class="ps-4">
                                <div class="fw-medium">{{ $reporte->fecha_pago?->format('d/m/Y') }}</div>
                                <small class="text-muted">Enviado {{ $reporte->created_at?->diffForHumans() }}</small>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $reporte->cliente?->nombre_completo ?? 'Cliente' }}</div>
                                <div class="text-muted small">
                                    {{ $reporte->cliente?->documento ?? '—' }} ·
                                    {{ $reporte->contrato?->numero_contrato ?? 'Contrato #' . $reporte->contrato_id }}
                                    @if($reporte->planPago)
                                        · Cuota #{{ $reporte->planPago->numero_cuota }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-medium">{{ ucfirst(str_replace('_', ' ', $reporte->metodo_pago)) }}</div>
                                <div class="text-muted small">
                                    Ref: <strong>{{ $reporte->referencia }}</strong>
                                    @if($reporte->banco_origen)
                                        · {{ $reporte->banco_origen }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold">${{ number_format((float) $reporte->monto_usd, 2) }}</div>
                                @if($reporte->monto_bs)
                                    <div class="text-muted small">Bs {{ number_format((float) $reporte->monto_bs, 2) }}</div>
                                @endif
                            </td>
                            <td>
                                @if($reporte->comprobante_url)
                                    <button type="button" class="btn p-0 border-0" wire:click="openReviewModal({{ $reporte->id }})" title="Ver comprobante">
                                        <img src="{{ $reporte->comprobante_url }}" alt="Comprobante {{ $reporte->referencia }}"
                                             width="48" height="48" class="rounded border object-fit-cover">
                                    </button>
                                @else
                                    <span class="text-muted small">Sin imagen</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $estadoClases[$reporte->estado] ?? 'bg-label-secondary' }}">
                                    {{ ucfirst($reporte->estado) }}
                                </span>
                                @if($reporte->estado === 'rechazado' && $reporte->motivo_rechazo)
                                    <div class="text-danger small mt-1" style="max-width: 220px;">
                                        {{ \Illuminate\Support\Str::limit($reporte->motivo_rechazo, 60) }}
                                    </div>
                                @elseif($reporte->estado === 'aprobado' && $reporte->pago)
                                    <div class="text-muted small mt-1">{{ $reporte->pago->numero_completo }}</div>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                @if($reporte->estado === 'pendiente')
                                    <div class="d-inline-flex gap-1">
                                        @if(auth()->user()->can('create pagos') || auth()->user()->can('edit pagos'))
                                            <button type="button" class="btn btn-sm btn-success" wire:click="openReviewModal({{ $reporte->id }})">
                                                <i class="ri ri-check-line me-1"></i> Revisar
                                            </button>
                                            <button type="button" class="btn btn-sm btn-label-danger" wire:click="openRejectModal({{ $reporte->id }})">
                                                <i class="ri ri-close-line"></i>
                                            </button>
                                        @endif
                                    </div>
                                @elseif($reporte->pago_id)
                                    <a href="{{ route('admin.pagos.show', $reporte->pago_id) }}" class="btn btn-sm btn-label-primary">
                                        <i class="ri ri-eye-line me-1"></i> Ver Recibo
                                    </a>
                                @else
                                    <button type="button" class="btn btn-sm btn-label-secondary" wire:click="openReviewModal({{ $reporte->id }})">
                                        <i class="ri ri-eye-line me-1"></i> Ver Detalle
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="ri ri-inbox-line fs-2 d-block mb-2"></i>
                                No hay reportes de pago para los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="text-muted small">
                @if($reportes->total() > 0)
                    Mostrando {{ $reportes->firstItem() }}–{{ $reportes->lastItem() }} de {{ $reportes->total() }} reportes
                @else
                    0 reportes
                @endif
            </div>
            {{ $reportes->links('livewire.pagination') }}
        </div>
    </div>

    @if($showReviewModal && $selectedReporte)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0, 0, 0, .55);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Revisar Reporte de Pago #{{ $selectedReporte->id }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModals" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="border rounded p-2 text-center bg-light">
                                    @if($selectedReporte->comprobante_url)
                                        <a href="{{ $selectedReporte->comprobante_url }}" target="_blank" rel="noopener">
                                            <img src="{{ $selectedReporte->comprobante_url }}" alt="Comprobante de pago"
                                                 class="img-fluid rounded" style="max-height: 360px; object-fit: contain;">
                                        </a>
                                        <div class="mt-2">
                                            <a href="{{ $selectedReporte->comprobante_url }}" target="_blank" rel="noopener" class="btn btn-xs btn-label-primary">
                                                <i class="ri ri-external-link-line me-1"></i> Abrir imagen completa
                                            </a>
                                        </div>
                                    @else
                                        <div class="py-5 text-muted">Sin imagen adjunta</div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <dl class="row mb-3 small">
                                    <dt class="col-sm-5 text-muted">Cliente:</dt>
                                    <dd class="col-sm-7 fw-semibold">{{ $selectedReporte->cliente?->nombre_completo }}</dd>

                                    <dt class="col-sm-5 text-muted">Contrato:</dt>
                                    <dd class="col-sm-7">{{ $selectedReporte->contrato?->numero_contrato }}</dd>

                                    <dt class="col-sm-5 text-muted">Cuota:</dt>
                                    <dd class="col-sm-7">{{ $selectedReporte->planPago ? 'Cuota #' . $selectedReporte->planPago->numero_cuota : 'Siguiente cuota abierta' }}</dd>

                                    <dt class="col-sm-5 text-muted">Método:</dt>
                                    <dd class="col-sm-7">{{ ucfirst(str_replace('_', ' ', $selectedReporte->metodo_pago)) }}</dd>

                                    <dt class="col-sm-5 text-muted">Banco:</dt>
                                    <dd class="col-sm-7">{{ $selectedReporte->banco_origen ?: '—' }}</dd>

                                    <dt class="col-sm-5 text-muted">Referencia:</dt>
                                    <dd class="col-sm-7 fw-bold">{{ $selectedReporte->referencia }}</dd>

                                    <dt class="col-sm-5 text-muted">Fecha pago:</dt>
                                    <dd class="col-sm-7">{{ $selectedReporte->fecha_pago?->format('d/m/Y') }}</dd>

                                    <dt class="col-sm-5 text-muted">Monto USD:</dt>
                                    <dd class="col-sm-7 fw-bold text-primary">${{ number_format((float) $selectedReporte->monto_usd, 2) }}</dd>

                                    @if($selectedReporte->monto_bs)
                                        <dt class="col-sm-5 text-muted">Monto Bs:</dt>
                                        <dd class="col-sm-7">Bs {{ number_format((float) $selectedReporte->monto_bs, 2) }}</dd>
                                    @endif

                                    @if($selectedReporte->notas)
                                        <dt class="col-sm-5 text-muted">Notas cliente:</dt>
                                        <dd class="col-sm-7">{{ $selectedReporte->notas }}</dd>
                                    @endif
                                </dl>

                                @if($selectedReporte->estado === 'pendiente')
                                    @if($cajaAbiertaLabel)
                                        <div class="alert alert-info py-2 small">
                                            <i class="ri ri-safe-2-line me-1"></i> Se registrará en: <strong>{{ $cajaAbiertaLabel }}</strong>
                                        </div>
                                    @else
                                        <div class="alert alert-warning py-2 small">
                                            <i class="ri ri-alert-line me-1"></i> No hay una caja abierta hoy; el pago se emitirá sin caja vinculada.
                                        </div>
                                    @endif

                                    <div class="mb-2">
                                        <label for="observaciones-aprobacion" class="form-label small">Observaciones internas (opcional)</label>
                                        <textarea id="observaciones-aprobacion" rows="2" class="form-control form-control-sm"
                                                  wire:model="observacionesAprobacion" placeholder="Nota de conciliación bancaria..."></textarea>
                                    </div>
                                @elseif($selectedReporte->estado === 'rechazado')
                                    <div class="alert alert-danger py-2 small mb-0">
                                        <strong>Motivo de rechazo:</strong> {{ $selectedReporte->motivo_rechazo }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" wire:click="closeModals">Cerrar</button>
                        @if($selectedReporte->estado === 'pendiente')
                            <button type="button" class="btn btn-label-danger" wire:click="openRejectModal({{ $selectedReporte->id }})">
                                <i class="ri ri-close-line me-1"></i> Rechazar
                            </button>
                            <button type="button" class="btn btn-success" wire:click="aprobar" wire:loading.attr="disabled" wire:target="aprobar">
                                <span wire:loading.remove wire:target="aprobar"><i class="ri ri-check-double-line me-1"></i> Aprobar y Emitir Pago</span>
                                <span wire:loading wire:target="aprobar">Procesando...</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($showRejectModal && $selectedReporte)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0, 0, 0, .55);" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Rechazar Reporte #{{ $selectedReporte->id }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModals" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-2">
                            Cliente: <strong>{{ $selectedReporte->cliente?->nombre_completo }}</strong> ·
                            Ref: <strong>{{ $selectedReporte->referencia }}</strong>
                        </p>

                        <div class="mb-3 d-flex flex-wrap gap-1">
                            @foreach([
                                'Referencia no encontrada en movimientos bancarios',
                                'Comprobante ilegible o incompleto',
                                'El monto no coincide con la tasa BCV del día',
                                'Pago duplicado o ya registrado',
                            ] as $motivoRapido)
                                <button type="button" class="btn btn-xs btn-label-secondary" wire:click="setQuickReason('{{ $motivoRapido }}')">
                                    {{ $motivoRapido }}
                                </button>
                            @endforeach
                        </div>

                        <div>
                            <label for="motivo-rechazo" class="form-label">Motivo del rechazo <span class="text-danger">*</span></label>
                            <textarea id="motivo-rechazo" rows="3"
                                      class="form-control @error('motivoRechazo') is-invalid @enderror"
                                      wire:model="motivoRechazo"
                                      placeholder="Explica claramente por qué se rechaza el pago..."></textarea>
                            @error('motivoRechazo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" wire:click="closeModals">Cancelar</button>
                        <button type="button" class="btn btn-danger" wire:click="rechazar" wire:loading.attr="disabled" wire:target="rechazar">
                            <span wire:loading.remove wire:target="rechazar"><i class="ri ri-close-circle-line me-1"></i> Confirmar Rechazo</span>
                            <span wire:loading wire:target="rechazar">Rechazando...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
