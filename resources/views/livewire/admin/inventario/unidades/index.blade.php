<div class="unit-inventory-page">
    @if(session()->has('message'))
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2" role="alert">
            <i class="ri ri-checkbox-circle-line ri-20px"></i>
            <div>{{ session('message') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Inicio</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Inventario de unidades</li>
                </ol>
            </nav>
            <h4 class="mb-1">Inventario de unidades</h4>
            <p class="text-muted mb-0">Consulta y administra las motocicletas físicas de tus sucursales.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-label-success" wire:click="export" wire:loading.attr="disabled" wire:target="export">
                <span wire:loading.remove wire:target="export"><i class="ri ri-file-excel-2-line me-1"></i> Exportar</span>
                <span wire:loading wire:target="export"><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Preparando...</span>
            </button>
            @can('create moto unidades')
                <a href="{{ route('admin.inventario.unidades.create') }}" class="btn btn-primary">
                    <i class="ri ri-add-line me-1"></i> Registrar unidad
                </a>
            @endcan
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            ['label' => 'Unidades registradas', 'value' => $totalUnidades, 'icon' => 'ri-motorbike-line', 'color' => 'primary'],
            ['label' => 'Disponibles', 'value' => $disponibles, 'icon' => 'ri-checkbox-circle-line', 'color' => 'success'],
            ['label' => 'Reservadas', 'value' => $reservadas, 'icon' => 'ri-time-line', 'color' => 'warning'],
            ['label' => 'Vendidas', 'value' => $vendidas, 'icon' => 'ri-shopping-cart-line', 'color' => 'info'],
        ] as $estadistica)
            <div class="col-6 col-xl-3">
                <div class="card h-100">
                    <div class="card-body d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <p class="text-muted mb-1">{{ $estadistica['label'] }}</p>
                            <h4 class="mb-0">{{ number_format($estadistica['value']) }}</h4>
                        </div>
                        <span class="avatar">
                            <span class="avatar-initial rounded bg-label-{{ $estadistica['color'] }}">
                                <i class="ri {{ $estadistica['icon'] }} ri-24px"></i>
                            </span>
                        </span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <section class="card">
        <div class="card-header border-bottom">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h5 class="card-title mb-1">Unidades</h5>
                    <p class="text-muted mb-0 small">Busca por modelo, VIN, motor, placa o color y combina filtros para acotar resultados.</p>
                </div>
                @if($search !== '' || $moto_id !== '' || $estado !== '' || $empresa_id !== '' || $sucursal_id !== '')
                    <button type="button" class="btn btn-sm btn-label-secondary" wire:click="clearFilters">
                        <i class="ri ri-close-circle-line me-1"></i> Limpiar filtros
                    </button>
                @endif
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-12 col-xl-4">
                    <label for="unidad-search" class="form-label">Buscar</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="ri ri-search-line"></i></span>
                        <input id="unidad-search" type="search" class="form-control" placeholder="VIN, motor, placa, modelo..."
                               autocomplete="off" wire:model.live.debounce.300ms="search">
                        <span wire:loading wire:target="search" class="input-group-text">
                            <span class="spinner-border spinner-border-sm text-primary" role="status" aria-label="Buscando"></span>
                        </span>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <label for="unidad-moto-filter" class="form-label">Modelo</label>
                    <select id="unidad-moto-filter" class="form-select" wire:model.live="moto_id">
                        <option value="">Todos los modelos</option>
                        @foreach($motos as $moto)
                            <option value="{{ $moto->id }}">{{ $moto->titulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <label for="unidad-estado-filter" class="form-label">Estado</label>
                    <select id="unidad-estado-filter" class="form-select" wire:model.live="estado">
                        <option value="">Todos los estados</option>
                        <option value="disponible">Disponible</option>
                        <option value="reservado">Reservada</option>
                        <option value="vendido">Vendida</option>
                        <option value="mantenimiento">En mantenimiento</option>
                        <option value="baja">Dada de baja</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <label for="unidad-empresa-filter" class="form-label">Empresa</label>
                    <select id="unidad-empresa-filter" class="form-select" wire:model.live="empresa_id">
                        <option value="">Todas las empresas</option>
                        @foreach($empresas as $empresa)
                            <option value="{{ $empresa->id }}">{{ $empresa->razon_social }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <label for="unidad-sucursal-filter" class="form-label">Sucursal</label>
                    <select id="unidad-sucursal-filter" class="form-select" wire:model.live="sucursal_id" @disabled(!$empresa_id)>
                        <option value="">Todas las sucursales</option>
                        @foreach($sucursales as $sucursal)
                            <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card-datatable table-responsive" wire:loading.class="opacity-50" wire:target="search,moto_id,estado,empresa_id,sucursal_id,perPage,sort">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="ps-4">Unidad</th>
                        <th scope="col">
                            <button type="button" class="btn btn-link p-0 fw-semibold text-body text-decoration-none"
                                    wire:click="sort('vin')">
                                Identificación
                                @if($sortBy === 'vin')
                                    <i class="ri ri-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}-line ms-1"></i>
                                @endif
                            </button>
                        </th>
                        <th scope="col">Color / placa</th>
                        <th scope="col">
                            <button type="button" class="btn btn-link p-0 fw-semibold text-body text-decoration-none"
                                    wire:click="sort('precio_venta')">
                                Precio
                                @if($sortBy === 'precio_venta')
                                    <i class="ri ri-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}-line ms-1"></i>
                                @endif
                            </button>
                        </th>
                        <th scope="col">
                            <button type="button" class="btn btn-link p-0 fw-semibold text-body text-decoration-none"
                                    wire:click="sort('estado')">
                                Estado
                                @if($sortBy === 'estado')
                                    <i class="ri ri-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}-line ms-1"></i>
                                @endif
                            </button>
                        </th>
                        <th scope="col">Ubicación</th>
                        <th scope="col" class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($unidades as $unidad)
                        @php
                            $estadoClases = [
                                'disponible' => 'bg-label-success',
                                'reservado' => 'bg-label-warning',
                                'vendido' => 'bg-label-info',
                                'mantenimiento' => 'bg-label-danger',
                                'baja' => 'bg-label-secondary',
                            ];
                            $fotoPrincipal = $unidad->fotoPrincipal;
                        @endphp
                        <tr wire:key="unidad-{{ $unidad->id }}">
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    @if($fotoPrincipal)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($fotoPrincipal->ruta) }}"
                                             alt="" class="rounded object-fit-cover flex-shrink-0"
                                             width="52" height="52" loading="lazy">
                                    @else
                                        <span class="avatar flex-shrink-0">
                                            <span class="avatar-initial rounded bg-label-secondary">
                                                <i class="ri ri-motorbike-line ri-22px"></i>
                                            </span>
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.inventario.unidades.show', $unidad->id) }}"
                                           class="fw-semibold text-body text-decoration-none">
                                            {{ $unidad->moto->titulo ?? 'Modelo no disponible' }}
                                        </a>
                                        <div class="text-muted small">
                                            {{ $unidad->moto->anio ?? 'Año no especificado' }} · {{ ucfirst($unidad->condicion) }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-medium">{{ $unidad->vin ?: 'Sin VIN' }}</div>
                                <div class="text-muted small">Motor: {{ $unidad->numero_motor ?: '—' }}</div>
                            </td>
                            <td>
                                <div>{{ $unidad->color_especifico ?: '—' }}</div>
                                <div class="text-muted small">Placa: {{ $unidad->placa ?: '—' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">${{ number_format($unidad->precio_venta, 2) }}</div>
                                <div class="text-muted small">Ingreso: {{ $unidad->fecha_ingreso?->format('d/m/Y') ?? '—' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $estadoClases[$unidad->estado] ?? 'bg-label-primary' }}">
                                    {{ ucfirst($unidad->estado) }}
                                </span>
                            </td>
                            <td>
                                <div>{{ $unidad->empresa->razon_social ?? 'Sin empresa' }}</div>
                                <div class="text-muted small">{{ $unidad->sucursal->nombre ?? 'Sin sucursal' }}</div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('admin.inventario.unidades.show', $unidad->id) }}"
                                       class="btn btn-sm btn-icon btn-label-primary" aria-label="Ver detalle de la unidad">
                                        <i class="ri ri-eye-line"></i>
                                    </a>
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-sm btn-icon btn-text-secondary dropdown-toggle hide-arrow"
                                                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Más acciones">
                                            <i class="ri ri-more-2-line"></i>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-end">
                                            @can('edit moto unidades')
                                                <a class="dropdown-item" href="{{ route('admin.inventario.unidades.edit', $unidad->id) }}">
                                                    <i class="ri ri-pencil-line me-2"></i> Editar unidad
                                                </a>
                                            @endcan
                                            <a class="dropdown-item" href="{{ route('admin.inventario.unidades.history', $unidad->id) }}">
                                                <i class="ri ri-time-line me-2"></i> Ver historial
                                            </a>
                                            @if($unidad->estado === 'disponible')
                                                @can('delete moto unidades')
                                                    <div class="dropdown-divider"></div>
                                                    <button type="button" class="dropdown-item text-danger"
                                                            wire:click="delete({{ $unidad->id }})"
                                                            wire:confirm="¿Estás seguro de eliminar esta unidad?">
                                                        <i class="ri ri-delete-bin-line me-2"></i> Eliminar
                                                    </button>
                                                @endcan
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <span class="avatar avatar-xl mb-3">
                                    <span class="avatar-initial rounded-circle bg-label-secondary">
                                        <i class="ri ri-search-eye-line ri-28px"></i>
                                    </span>
                                </span>
                                <h6 class="mb-1">No encontramos unidades</h6>
                                <p class="text-muted mb-3">Prueba con otros términos o elimina alguno de los filtros.</p>
                                <div class="d-flex justify-content-center gap-2">
                                    <button type="button" class="btn btn-label-secondary" wire:click="clearFilters">Limpiar filtros</button>
                                    @can('create moto unidades')
                                        <a href="{{ route('admin.inventario.unidades.create') }}" class="btn btn-primary">
                                            <i class="ri ri-add-line me-1"></i> Registrar unidad
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small">
                @if($unidades->total() > 0)
                    Mostrando <strong>{{ $unidades->firstItem() }}–{{ $unidades->lastItem() }}</strong>
                    de <strong>{{ $unidades->total() }}</strong> unidades
                @else
                    0 unidades encontradas
                @endif
                <label for="unidad-per-page" class="ms-2">Por página</label>
                <select id="unidad-per-page" class="form-select form-select-sm d-inline-block w-auto ms-1" wire:model.live.number="perPage">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
            {{ $unidades->links('livewire.pagination') }}
        </div>
    </section>
</div>
