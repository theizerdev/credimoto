@php
    $modoEdicion = $modoEdicion ?? isset($fotosGuardadas);
    $fotosGuardadas = $fotosGuardadas ?? null;
@endphp

<section class="card unit-form-section" aria-labelledby="unidad-fotos-heading">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <span class="avatar">
                <span class="avatar-initial rounded bg-label-primary">
                    <i class="ri ri-image-add-line ri-22px"></i>
                </span>
            </span>
            <div>
                <h5 id="unidad-fotos-heading" class="card-title mb-1">Galería de la unidad</h5>
                <p class="mb-0 text-muted small">Agrega imágenes claras del frente, laterales y detalles.</p>
            </div>
        </div>
        <span class="badge bg-label-secondary">
            {{ $modoEdicion && $fotosGuardadas ? $fotosGuardadas->count() : 0 }} / 10 fotos guardadas
        </span>
    </div>

    <div class="card-body">
        <div
            x-data="{ arrastrando: false }"
            @dragenter.prevent.stop="arrastrando = true"
            @dragover.prevent.stop="arrastrando = true"
            @dragleave.prevent.stop="arrastrando = false"
            @drop.prevent.stop="
                arrastrando = false;
                const input = $refs.fotos;
                const transferencia = new DataTransfer();
                [...input.files, ...$event.dataTransfer.files].forEach(archivo => transferencia.items.add(archivo));
                input.files = transferencia.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            "
            :class="arrastrando ? 'is-dragging' : ''"
            class="unit-photo-dropzone"
        >
            <input
                x-ref="fotos"
                id="unidad-fotos"
                type="file"
                wire:model="fotos"
                accept=".jpg,.jpeg,.png,.webp"
                multiple
                class="unit-photo-input"
                aria-label="Seleccionar fotos de la unidad"
                @disabled($modoEdicion && $fotosGuardadas && $fotosGuardadas->count() >= 10)
            >
            <div class="unit-photo-content text-center p-4 p-md-5">
                <span class="avatar mb-3">
                    <span class="avatar-initial rounded-circle bg-label-primary">
                        <i class="ri ri-upload-cloud-2-line ri-28px"></i>
                    </span>
                </span>
                <h6 class="mb-1">Arrastra tus fotos aquí</h6>
                <p class="text-muted mb-3">o haz clic para seleccionarlas desde tu dispositivo</p>
                <span class="btn btn-sm btn-label-primary">
                    <i class="ri ri-image-add-line me-1"></i> Seleccionar fotos
                </span>
                <div class="form-text mt-3">JPG, PNG o WEBP · Máximo 10 fotos en total · 5 MB por foto</div>
            </div>
        </div>

        @error('fotos')
            <div class="alert alert-danger d-flex align-items-start gap-2 mt-3 mb-0" role="alert">
                <i class="ri ri-error-warning-line ri-20px mt-1"></i>
                <div>
                    @if($message === 'The fotos failed to upload.')
                        No se pudo completar la carga. Verifica tu conexión y que cada imagen pese menos de 5 MB.
                    @else
                        {{ $message }}
                    @endif
                </div>
            </div>
        @enderror
        @foreach($errors->get('fotos.*') as $mensaje)
            <div class="alert alert-danger d-flex align-items-start gap-2 mt-2 mb-0" role="alert">
                <i class="ri ri-error-warning-line ri-20px mt-1"></i>
                <span>{{ $mensaje }}</span>
            </div>
        @endforeach

        <div wire:loading wire:target="fotos" class="mt-3" role="status" aria-live="polite">
            <div class="d-flex align-items-center gap-2 text-primary small mb-2">
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                Subiendo y preparando tus fotos...
            </div>
            <div class="progress" style="height: 5px;">
                <div class="progress-bar progress-bar-striped progress-bar-animated w-100"></div>
            </div>
        </div>

        @if(!empty($fotos))
            <div class="mt-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">Fotos nuevas</h6>
                    <span class="text-muted small">{{ count($fotos) }} seleccionada(s)</span>
                </div>
                <div class="row g-3">
                    @foreach($fotos as $indice => $foto)
                        <div class="col-6 col-md-4 col-xl-3" wire:key="foto-nueva-{{ $indice }}">
                            <div class="position-relative">
                                <img src="{{ $foto->temporaryUrl() }}" alt="Vista previa de {{ $foto->getClientOriginalName() }}"
                                     class="img-fluid rounded border w-100 unit-photo-preview">
                                <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2"
                                        wire:click="quitarFotoNueva({{ $indice }})" aria-label="Quitar {{ $foto->getClientOriginalName() }}">
                                    <i class="ri ri-close-line"></i>
                                </button>
                            </div>
                            <small class="text-muted text-truncate d-block mt-1" title="{{ $foto->getClientOriginalName() }}">
                                {{ $foto->getClientOriginalName() }}
                            </small>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($modoEdicion && $fotosGuardadas && $fotosGuardadas->isNotEmpty())
            <div class="mt-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">Fotos actuales</h6>
                    <span class="text-muted small">Se conservan al guardar, a menos que las elimines.</span>
                </div>
                <div class="row g-3">
                    @foreach($fotosGuardadas as $fotoGuardada)
                        <div class="col-6 col-md-4 col-xl-3" wire:key="foto-guardada-{{ $fotoGuardada->id }}">
                            <div class="position-relative">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($fotoGuardada->ruta) }}"
                                     alt="{{ $fotoGuardada->descripcion ?? 'Foto de la unidad' }}"
                                     class="img-fluid rounded border w-100 unit-photo-preview">
                                <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2"
                                        wire:click="eliminarFoto({{ $fotoGuardada->id }})"
                                        wire:confirm="¿Eliminar esta foto de la unidad?"
                                        aria-label="Eliminar foto guardada">
                                    <i class="ri ri-delete-bin-line"></i>
                                </button>
                            </div>
                            @if($fotoGuardada->descripcion)
                                <small class="text-muted d-block mt-1">{{ $fotoGuardada->descripcion }}</small>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
