@push('styles')
<style>
    .unit-photo-dropzone {
        position: relative;
        overflow: hidden;
        border: 2px dashed var(--bs-border-color);
        border-radius: .75rem;
        background: var(--bs-body-bg);
        transition: border-color .2s ease, background-color .2s ease;
    }

    .unit-photo-dropzone:hover,
    .unit-photo-dropzone.is-dragging {
        border-color: var(--bs-primary);
        background: rgba(var(--bs-primary-rgb), .05);
    }

    .unit-photo-input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }

    .unit-photo-input:focus-visible + .unit-photo-content {
        outline: 2px solid var(--bs-primary);
        outline-offset: 3px;
    }

    .unit-photo-preview {
        height: 150px;
        object-fit: cover;
    }

    .unit-form-section .card-header {
        background: transparent;
    }

    .unit-form-actions {
        position: sticky;
        bottom: 1rem;
        z-index: 5;
        box-shadow: 0 .25rem 1rem rgba(34, 48, 62, .12);
    }

    @media (max-width: 575.98px) {
        .unit-form-actions .card-body {
            align-items: stretch !important;
            flex-direction: column;
        }

        .unit-form-actions .btn {
            width: 100%;
        }
    }
</style>
@endpush

@php
    $motoSeleccionada = $motos->firstWhere('id', $moto_id);
@endphp

<div class="row g-4">
    <div class="col-lg-8">
        <section class="card unit-form-section mb-4" aria-labelledby="unidad-modelo-heading">
            <div class="card-header d-flex align-items-center gap-3 border-bottom">
                <span class="avatar">
                    <span class="avatar-initial rounded bg-label-primary">
                        <i class="ri ri-map-pin-line ri-22px"></i>
                    </span>
                </span>
                <div>
                    <h5 id="unidad-modelo-heading" class="card-title mb-1">Modelo y ubicación</h5>
                    <p class="mb-0 text-muted small">Define a qué moto y sede pertenecerá esta unidad.</p>
                </div>
            </div>
            <div class="card-body">
                @if($motos->isEmpty() || $empresas->isEmpty())
                    <div class="alert alert-warning d-flex align-items-start gap-2 mb-4" role="alert">
                        <i class="ri ri-error-warning-line ri-20px mt-1"></i>
                        <div>
                            @if($motos->isEmpty())
                                No hay modelos activos disponibles para registrar una unidad.
                            @endif
                            @if($motos->isEmpty() && $empresas->isEmpty())
                                <br>
                            @endif
                            @if($empresas->isEmpty())
                                No hay empresas disponibles para tu usuario.
                            @endif
                        </div>
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-12">
                        <label for="moto_id" class="form-label">Modelo de motocicleta <span class="text-danger">*</span></label>
                        <select wire:model.live="moto_id" id="moto_id" class="form-select @error('moto_id') is-invalid @enderror">
                            <option value="">Selecciona un modelo</option>
                            @foreach($motos as $moto)
                                <option value="{{ $moto->id }}">{{ $moto->titulo }} · {{ $moto->marca }} {{ $moto->modelo }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Al elegir un modelo se sugerirán su color y precios de referencia.</div>
                        @error('moto_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="empresa_id" class="form-label">Empresa propietaria <span class="text-danger">*</span></label>
                        <select wire:model.live="empresa_id" id="empresa_id" class="form-select @error('empresa_id') is-invalid @enderror">
                            <option value="">Selecciona una empresa</option>
                            @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->razon_social }}</option>
                            @endforeach
                        </select>
                        @error('empresa_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="sucursal_id" class="form-label">Sucursal o almacén <span class="text-danger">*</span></label>
                        <select wire:model="sucursal_id" id="sucursal_id" class="form-select @error('sucursal_id') is-invalid @enderror"
                                @disabled(empty($empresa_id))>
                            <option value="">Selecciona una sucursal</option>
                            @foreach($sucursales as $sucursal)
                                <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">{{ empty($empresa_id) ? 'Primero selecciona una empresa.' : 'Elige dónde se encuentra la unidad.' }}</div>
                        @error('sucursal_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </section>

        <section class="card unit-form-section mb-4" aria-labelledby="unidad-identificacion-heading">
            <div class="card-header d-flex align-items-center gap-3 border-bottom">
                <span class="avatar">
                    <span class="avatar-initial rounded bg-label-info">
                        <i class="ri ri-barcode-box-line ri-22px"></i>
                    </span>
                </span>
                <div>
                    <h5 id="unidad-identificacion-heading" class="card-title mb-1">Identificación y estado físico</h5>
                    <p class="mb-0 text-muted small">Registra los datos que permiten identificar la unidad.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="vin" class="form-label">VIN / serial de chasis</label>
                        <input type="text" id="vin" class="form-control text-uppercase @error('vin') is-invalid @enderror"
                               wire:model="vin" placeholder="Ej. 17 caracteres">
                        @error('vin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="numero_motor" class="form-label">Número de motor</label>
                        <input type="text" id="numero_motor" class="form-control text-uppercase @error('numero_motor') is-invalid @enderror"
                               wire:model="numero_motor" placeholder="Serial del motor">
                        @error('numero_motor') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="numero_chasis" class="form-label">Número de chasis</label>
                        <input type="text" id="numero_chasis" class="form-control text-uppercase @error('numero_chasis') is-invalid @enderror"
                               wire:model="numero_chasis" placeholder="Si es distinto al VIN">
                        @error('numero_chasis') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="placa" class="form-label">Placa <span class="text-muted fw-normal">(opcional)</span></label>
                        <input type="text" id="placa" class="form-control text-uppercase @error('placa') is-invalid @enderror"
                               wire:model="placa" placeholder="Ej. AB123CD">
                        @error('placa') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label for="color_especifico" class="form-label">Color <span class="text-danger">*</span></label>
                        <input type="text" id="color_especifico" class="form-control @error('color_especifico') is-invalid @enderror"
                               wire:model="color_especifico" placeholder="Ej. Rojo">
                        @error('color_especifico') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label for="condicion" class="form-label">Condición <span class="text-danger">*</span></label>
                        <select wire:model="condicion" id="condicion" class="form-select @error('condicion') is-invalid @enderror">
                            <option value="nuevo">Nueva</option>
                            <option value="usado">Usada</option>
                        </select>
                        @error('condicion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label for="kilometraje" class="form-label">Kilometraje <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" min="0" step="1" id="kilometraje"
                                   class="form-control @error('kilometraje') is-invalid @enderror"
                                   wire:model="kilometraje" placeholder="0">
                            <span class="input-group-text">km</span>
                        </div>
                        @error('kilometraje') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </section>

        <section class="card unit-form-section" aria-labelledby="unidad-notas-heading">
            <div class="card-header d-flex align-items-center gap-3 border-bottom">
                <span class="avatar">
                    <span class="avatar-initial rounded bg-label-secondary">
                        <i class="ri ri-sticky-note-line ri-22px"></i>
                    </span>
                </span>
                <div>
                    <h5 id="unidad-notas-heading" class="card-title mb-1">Notas internas</h5>
                    <p class="mb-0 text-muted small">Añade observaciones útiles para el equipo.</p>
                </div>
            </div>
            <div class="card-body">
                <label for="notas" class="form-label">Observaciones <span class="text-muted fw-normal">(opcional)</span></label>
                <textarea id="notas" rows="3" maxlength="500" class="form-control @error('notas') is-invalid @enderror"
                          wire:model="notas" placeholder="Detalles del estado, accesorios incluidos u otra información relevante"></textarea>
                <div class="form-text">Hasta 500 caracteres.</div>
                @error('notas') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </section>
    </div>

    <aside class="col-lg-4">
        <section class="card unit-form-section mb-4" aria-labelledby="unidad-precio-heading">
            <div class="card-header d-flex align-items-center gap-3 border-bottom">
                <span class="avatar">
                    <span class="avatar-initial rounded bg-label-success">
                        <i class="ri ri-money-dollar-circle-line ri-22px"></i>
                    </span>
                </span>
                <div>
                    <h5 id="unidad-precio-heading" class="card-title mb-1">Precio y control</h5>
                    <p class="mb-0 text-muted small">Completa los valores comerciales de la unidad.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="costo_compra" class="form-label">Costo de adquisición <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" min="0" step="0.01" id="costo_compra"
                               class="form-control @error('costo_compra') is-invalid @enderror"
                               wire:model="costo_compra" placeholder="0,00">
                    </div>
                    @error('costo_compra') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="precio_venta" class="form-label">Precio de venta <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" min="0" step="0.01" id="precio_venta"
                               class="form-control @error('precio_venta') is-invalid @enderror"
                               wire:model="precio_venta" placeholder="0,00">
                    </div>
                    @error('precio_venta') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="fecha_ingreso" class="form-label">Fecha de ingreso <span class="text-danger">*</span></label>
                    <input type="date" id="fecha_ingreso" class="form-control @error('fecha_ingreso') is-invalid @enderror"
                           wire:model="fecha_ingreso">
                    @error('fecha_ingreso') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                @if($modoEdicion)
                    <div>
                        <label for="estado" class="form-label">Estado en inventario <span class="text-danger">*</span></label>
                        <select wire:model="estado" id="estado" class="form-select @error('estado') is-invalid @enderror">
                            <option value="disponible">Disponible</option>
                            <option value="reservado">Reservada</option>
                            <option value="vendido">Vendida</option>
                            <option value="mantenimiento">En mantenimiento</option>
                            <option value="baja">Dada de baja</option>
                        </select>
                        @error('estado') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                @else
                    <div class="alert alert-success d-flex align-items-start gap-2 mb-0" role="status">
                        <i class="ri ri-checkbox-circle-line ri-20px mt-1"></i>
                        <span>La unidad se registrará como <strong>disponible</strong>.</span>
                    </div>
                @endif
            </div>
        </section>

        <section class="card unit-form-section">
            <div class="card-body">
                <h6 class="mb-2"><i class="ri ri-lightbulb-line text-warning me-1"></i> Resumen del modelo</h6>
                @if($motoSeleccionada)
                    <div class="fw-semibold">{{ $motoSeleccionada->titulo }}</div>
                    <div class="text-muted small">{{ $motoSeleccionada->marca }} {{ $motoSeleccionada->modelo }}</div>
                    @if($motoSeleccionada->anio)
                        <div class="text-muted small">Año {{ $motoSeleccionada->anio }}</div>
                    @endif
                @else
                    <p class="text-muted small mb-0">Selecciona un modelo para ver aquí el resumen de la motocicleta.</p>
                @endif
                <hr>
                <p class="text-muted small mb-0">
                    <i class="ri ri-information-line me-1"></i>
                    Los campos marcados con <span class="text-danger">*</span> son obligatorios.
                </p>
            </div>
        </section>
    </aside>

    <div class="col-12">
        @include('livewire.admin.inventario.unidades.partials.fotos-uploader', [
            'modoEdicion' => $modoEdicion,
            'fotosGuardadas' => $fotosGuardadas ?? null,
        ])
    </div>
</div>
