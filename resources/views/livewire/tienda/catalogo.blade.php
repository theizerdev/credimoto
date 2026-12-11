<div>
    <!-- Hero -->
    <section class="tienda-hero py-5">
        <div class="container py-2">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 rounded-pill px-3 py-2 mb-3">
                        <i class="ri ri-shield-check-line me-1"></i> Financiamiento directo · Cuotas claras a tasa BCV
                    </span>
                    <h1 class="fw-bold text-white mb-3" style="font-size: clamp(1.8rem, 3.2vw, 2.75rem); line-height: 1.15;">
                        Estrena tu moto hoy con cuotas cómodas y transparentes
                    </h1>
                    <p class="text-white text-opacity-75 mb-4" style="max-width: 560px;">
                        Explora nuestras motos disponibles en tiempo real, simula tu financiamiento al instante y gestiona tus pagos desde la web o la app móvil.
                    </p>

                    <div class="bg-white rounded-4 p-2 shadow-sm" style="max-width: 560px;">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-0 text-muted">
                                <i class="ri ri-search-line ri-20px"></i>
                            </span>
                            <input type="text"
                                   class="form-control border-0 shadow-none"
                                   wire:model.live.debounce.300ms="q"
                                   placeholder="Buscar por marca, modelo, cilindrada o color...">
                            @if($q || $marca || $tipo)
                                <button type="button" class="btn btn-light btn-sm rounded-3" wire:click="clearFilters">
                                    Limpiar
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-lg-5 d-none d-lg-block">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="rounded-4 p-3 bg-white bg-opacity-10 border border-white border-opacity-10">
                                <i class="ri ri-motorbike-line ri-24px text-white mb-2 d-block"></i>
                                <div class="fw-bold text-white">{{ $unidades->total() }} Motos</div>
                                <small class="text-white text-opacity-75">Disponibles ahora</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded-4 p-3 bg-white bg-opacity-10 border border-white border-opacity-10">
                                <i class="ri ri-calculator-line ri-24px text-white mb-2 d-block"></i>
                                <div class="fw-bold text-white">Simulador 24/7</div>
                                <small class="text-white text-opacity-75">Calcula tu cuota exacta</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded-4 p-3 bg-white bg-opacity-10 border border-white border-opacity-10">
                                <i class="ri ri-smartphone-line ri-24px text-white mb-2 d-block"></i>
                                <div class="fw-bold text-white">Pago Móvil</div>
                                <small class="text-white text-opacity-75">Y transferencia bancaria</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="rounded-4 p-3 bg-white bg-opacity-10 border border-white border-opacity-10">
                                <i class="ri ri-file-text-line ri-24px text-white mb-2 d-block"></i>
                                <div class="fw-bold text-white">Recibos PDF</div>
                                <small class="text-white text-opacity-75">Historial en tu cuenta</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Filtros y Catálogo -->
    <section class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button"
                        class="brand-pill {{ $marca === '' ? 'active' : '' }}"
                        wire:click="selectMarca('')">
                    Todas
                </button>
                @foreach($marcas as $m)
                    <button type="button"
                            class="brand-pill {{ $marca === $m ? 'active' : '' }}"
                            wire:click="selectMarca('{{ $m }}')">
                        {{ $m }}
                    </button>
                @endforeach
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($tipos->isNotEmpty())
                    <select class="form-select form-select-sm" style="width: auto;" wire:model.live="tipo">
                        <option value="">Todos los tipos</option>
                        @foreach($tipos as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                @endif

                <select class="form-select form-select-sm" style="width: auto;" wire:model.live="sort">
                    <option value="recientes">Más recientes</option>
                    <option value="precio_asc">Menor precio</option>
                    <option value="precio_desc">Mayor precio</option>
                </select>
            </div>
        </div>

        @if($unidades->isEmpty())
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                <i class="ri ri-motorbike-line ri-48px text-muted mb-2 d-block"></i>
                <h5 class="fw-bold mb-1">No encontramos motos con esos filtros</h5>
                <p class="text-muted small mb-3">Prueba limpiando tu búsqueda o seleccionando otra marca.</p>
                <div>
                    <button type="button" class="btn btn-primary btn-sm" wire:click="clearFilters">
                        Ver todo el catálogo
                    </button>
                </div>
            </div>
        @else
            <div class="row g-4">
                @foreach($unidades as $unidad)
                    @php
                        $moto = $unidad->moto;
                        $foto = $unidad->fotos->first();
                        $precioUsd = (float) $unidad->precio_venta;
                        $precioBs = $usdRate ? $precioUsd * $usdRate : null;
                        $cuotaDesde = round(($precioUsd * 0.70) / 48, 2);
                    @endphp
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <div class="moto-card h-100 d-flex flex-column">
                            <div class="moto-img-wrap">
                                @if($foto && $foto->url)
                                    <img src="{{ $foto->url }}" alt="{{ $moto?->marca }} {{ $moto?->modelo }}">
                                @else
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                        <i class="ri ri-motorbike-line ri-48px opacity-50"></i>
                                    </div>
                                @endif
                                <span class="badge bg-primary position-absolute top-0 start-0 m-2 rounded-pill">
                                    {{ ucfirst($unidad->condicion ?? 'Nuevo') }}
                                </span>
                                @if($moto?->anio)
                                    <span class="badge bg-dark bg-opacity-75 position-absolute top-0 end-0 m-2 rounded-pill">
                                        {{ $moto->anio }}
                                    </span>
                                @endif
                            </div>

                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 0.72rem;">
                                    {{ $moto?->marca }} @if($moto?->cilindrada) · {{ $moto->cilindrada }} @endif
                                </div>
                                <h6 class="fw-bold text-dark mt-1 mb-1">
                                    {{ $moto?->marca }} {{ $moto?->modelo }}
                                </h6>
                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    @if($moto?->tipo)
                                        <span class="badge bg-label-secondary">{{ $moto->tipo }}</span>
                                    @endif
                                    @if($unidad->color_especifico ?: $moto?->color_principal)
                                        <span class="badge bg-label-info">{{ $unidad->color_especifico ?: $moto?->color_principal }}</span>
                                    @endif
                                </div>

                                <div class="mt-auto pt-2 border-top">
                                    <div class="d-flex justify-content-between align-items-baseline">
                                        <span class="fs-5 fw-bold text-dark">${{ number_format($precioUsd, 2) }}</span>
                                        <span class="small text-primary fw-semibold">Desde ${{ number_format($cuotaDesde, 2) }}/sem</span>
                                    </div>
                                    @if($precioBs)
                                        <div class="small text-muted mb-3">
                                            Bs {{ number_format($precioBs, 2, ',', '.') }}
                                        </div>
                                    @endif

                                    <button type="button"
                                            class="btn btn-primary w-100 btn-sm"
                                            wire:click="openDetalle({{ $unidad->id }})">
                                        <i class="ri ri-calculator-line me-1"></i> Ver y Simular Cuotas
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($unidades->hasPages())
                <div class="mt-4 d-flex justify-content-center">
                    {{ $unidades->links() }}
                </div>
            @endif
        @endif
    </section>

    <!-- Modal Detalle y Simulador -->
    @if($selectedUnidad)
        @php
            $m = $selectedUnidad->moto;
            $mainFoto = $selectedUnidad->fotos->first();
        @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.55);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">
                                {{ $m?->marca }} {{ $m?->modelo }} @if($m?->anio) ({{ $m->anio }}) @endif
                            </h5>
                            <small class="text-muted">
                                {{ $selectedUnidad->sucursal?->nombre ?? 'Disponible para entrega' }}
                            </small>
                        </div>
                        <button type="button" class="btn-close" wire:click="closeDetalle"></button>
                    </div>

                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-md-5">
                                <div class="rounded-3 overflow-hidden bg-light mb-3" style="height: 220px;">
                                    @if($mainFoto && $mainFoto->url)
                                        <img src="{{ $mainFoto->url }}" class="w-100 h-100" style="object-fit: cover;" alt="{{ $m?->modelo }}">
                                    @else
                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                            <i class="ri ri-motorbike-line ri-48px"></i>
                                        </div>
                                    @endif
                                </div>

                                <div class="bg-light rounded-3 p-3 small">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted">Precio de contado</span>
                                        <strong class="text-dark">${{ number_format((float) $selectedUnidad->precio_venta, 2) }}</strong>
                                    </div>
                                    @if($usdRate)
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">Equivalente Bs</span>
                                            <span>Bs {{ number_format((float) $selectedUnidad->precio_venta * $usdRate, 2, ',', '.') }}</span>
                                        </div>
                                    @endif
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted">Cilindrada</span>
                                        <span>{{ $m?->cilindrada ?? 'N/A' }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Color</span>
                                        <span>{{ $selectedUnidad->color_especifico ?: ($m?->color_principal ?? 'N/A') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-7">
                                <h6 class="fw-bold mb-3">
                                    <i class="ri ri-calculator-line text-primary me-1"></i> Simula tu Financiamiento
                                </h6>

                                <div class="row g-3 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold">Inicial (USD)</label>
                                        <input type="number" step="10" min="0"
                                               class="form-control form-control-sm"
                                               wire:model.live.debounce.250ms="simInicial">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold">Frecuencia</label>
                                        <select class="form-select form-select-sm" wire:model.live="simFrecuencia">
                                            <option value="semanal">Semanal</option>
                                            <option value="quincenal">Quincenal</option>
                                            <option value="mensual">Mensual</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Plazo ({{ $simPlazoSemanas }} semanas / {{ round($simPlazoSemanas / 4, 1) }} meses)</label>
                                        <input type="range" class="form-range" min="12" max="72" step="4" wire:model.live="simPlazoSemanas">
                                    </div>
                                </div>

                                @if(!empty($simulacion))
                                    <div class="rounded-3 border border-primary bg-primary bg-opacity-10 p-3 mb-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <div class="small text-primary fw-semibold">Cuota estimada ({{ $simFrecuencia }})</div>
                                                <div class="fs-4 fw-bold text-primary">
                                                    ${{ number_format((float) ($simulacion['cuota_estimada_usd'] ?? 0), 2) }}
                                                </div>
                                            </div>
                                            <div class="text-end small">
                                                <div><strong>{{ $simulacion['num_cuotas'] ?? 0 }}</strong> cuotas</div>
                                                <div class="text-muted">Financiado: ${{ number_format((float) ($simulacion['monto_financiado'] ?? 0), 2) }}</div>
                                            </div>
                                        </div>
                                        @if($usdRate && !empty($simulacion['cuota_estimada_usd']))
                                            <div class="small text-muted mt-1">
                                                Aprox. Bs {{ number_format((float) $simulacion['cuota_estimada_usd'] * $usdRate, 2, ',', '.') }} a tasa BCV
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <div class="d-grid gap-2">
                                    @auth
                                        <a href="{{ auth()->user()->cliente_id ? url('/cliente/app') : url('/admin/contratos/crear') }}"
                                           class="btn btn-primary">
                                            <i class="ri ri-check-double-line me-1"></i> Continuar con mi solicitud
                                        </a>
                                    @else
                                        <a href="{{ route('register') }}" class="btn btn-primary">
                                            <i class="ri ri-user-add-line me-1"></i> Regístrate para solicitar esta moto
                                        </a>
                                        <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">
                                            ¿Ya tienes cuenta? Inicia sesión
                                        </a>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
