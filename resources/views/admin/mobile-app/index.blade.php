<x-dynamic-component :component="$layoutComponent" :title="'Distribución App Android (APK)'">
    @push('styles')
    <style>
        .apk-dropzone {
            border: 2px dashed rgba(var(--bs-primary-rgb), 0.45);
            border-radius: 0.75rem;
            background: rgba(var(--bs-primary-rgb), 0.04);
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .apk-dropzone:hover,
        .apk-dropzone.is-dragover {
            border-color: var(--bs-primary);
            background: rgba(var(--bs-primary-rgb), 0.1);
            transform: translateY(-1px);
        }
        .qr-preview-box svg {
            width: 220px;
            height: 220px;
            max-width: 100%;
            height: auto;
            display: block;
        }
        .hash-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.85rem;
        }
    </style>
    @endpush

    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="mb-0 fw-bold">
                    <i class="ri ri-android-line text-success me-1"></i>
                    Distribución App Android (APK)
                </h4>
                <span class="badge bg-label-danger">
                    <i class="ri ri-shield-star-line me-1"></i>Solo Super Administrador
                </span>
            </div>
            <p class="text-muted mb-0">
                Publica el APK firmado en <code>/app</code>, actualiza la versión para el aviso automático y descarga el QR oficial.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-secondary" data-copy-text="{{ $landingUrl }}" data-copy-label="Enlace /app copiado">
                <i class="ri ri-file-copy-line me-1"></i>Copiar enlace
            </button>
            <a href="{{ $landingUrl }}" target="_blank" rel="noopener" class="btn btn-primary">
                <i class="ri ri-external-link-line me-1"></i>Abrir /app
            </a>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ri ri-checkbox-circle-line me-1"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ri ri-error-warning-line me-1"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <div class="fw-semibold mb-1">
                <i class="ri ri-error-warning-line me-1"></i>Por favor revisa los siguientes campos:
            </div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if (!$meta['is_directory_writable'])
        <div class="alert alert-warning" role="alert">
            <i class="ri ri-alert-line me-1"></i>
            <strong>Atención:</strong> El directorio de descargas (<code>public/downloads</code>) no tiene permisos de escritura. Verifica los permisos en el servidor antes de subir el APK.
        </div>
    @endif

    {{-- Dynamic Upload Alert Container --}}
    <div id="apkUploadAlert" class="d-none mb-4"></div>

    {{-- KPI Stat Cards --}}
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="mb-1 text-muted small">Estado en /app</p>
                            @if ($meta['apk_available'])
                                <h5 class="mb-1 text-success fw-bold">Disponible</h5>
                                <small class="text-muted">
                                    {{ $meta['is_external'] ? 'Enlace externo activo' : 'APK local alojado' }}
                                </small>
                            @else
                                <h5 class="mb-1 text-warning fw-bold">Sin APK</h5>
                                <small class="text-muted">Sube un archivo .apk</small>
                            @endif
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded {{ $meta['apk_available'] ? 'bg-label-success' : 'bg-label-warning' }}">
                                <i class="ri {{ $meta['apk_available'] ? 'ri-checkbox-circle-line' : 'ri-time-line' }} ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="mb-1 text-muted small">Versión publicada</p>
                            <h5 class="mb-1 fw-bold">v{{ $meta['latest_version'] }}</h5>
                            <small class="text-muted">
                                Código {{ $meta['latest_version_code'] }} · Mín. {{ $meta['min_supported_version_code'] }}
                            </small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ri ri-price-tag-3-line ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="mb-1 text-muted small">Tamaño del APK</p>
                            <h5 class="mb-1 fw-bold">{{ $meta['apk_size_label'] ?? '—' }}</h5>
                            <small class="text-muted">
                                {{ $meta['updated_label'] ? 'Act. ' . $meta['updated_label'] : 'Sin fecha' }}
                            </small>
                        </div>
                        <div class="avatar">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ri ri-hard-drive-2-line ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="overflow-hidden pe-2">
                            <p class="mb-1 text-muted small">Huella SHA-256</p>
                            @if ($meta['sha256'])
                                <h6 class="mb-1 hash-mono text-truncate" title="{{ $meta['sha256'] }}">
                                    {{ $meta['sha256_short'] }}
                                </h6>
                                <button type="button"
                                        class="btn btn-link btn-sm p-0 text-decoration-none"
                                        data-copy-text="{{ $meta['sha256'] }}"
                                        data-copy-label="SHA-256 copiado">
                                    <i class="ri ri-file-copy-line me-1"></i>Copiar hash
                                </button>
                            @else
                                <h5 class="mb-1 fw-bold">—</h5>
                                <small class="text-muted">Sin APK local</small>
                            @endif
                        </div>
                        <div class="avatar flex-shrink-0">
                            <span class="avatar-initial rounded bg-label-secondary">
                                <i class="ri ri-fingerprint-line ri-24px"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Content --}}
    <div class="row g-4">
        {{-- Left Column --}}
        <div class="col-lg-7 d-flex flex-column gap-4">
            {{-- APK Upload Card --}}
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="card-title mb-0">
                            <i class="ri ri-upload-cloud-2-line text-primary me-1"></i>
                            Subir archivo APK firmado
                        </h5>
                        <small class="text-muted">
                            Carga por fragmentos de 2 MB (soporta APKs de hasta 250 MB sin errores de límite PHP/Cloudflare).
                        </small>
                    </div>
                    <span class="badge bg-label-info">{{ $meta['package'] }}</span>
                </div>
                <div class="card-body">
                    {{-- Current APK Status --}}
                    @if ($meta['local_exists'])
                        <div class="border rounded p-3 mb-3 bg-light">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div>
                                    <div class="fw-semibold">
                                        <i class="ri ri-file-zip-line text-success me-1"></i>
                                        {{ $meta['apk_original_name'] ?: $meta['apk_filename'] }}
                                    </div>
                                    <div class="small text-muted">
                                        Tamaño: <strong>{{ $meta['apk_size_label'] }}</strong>
                                        @if ($meta['updated_label'])
                                            · Actualizado: <strong>{{ $meta['updated_label'] }}</strong>
                                        @endif
                                        @if ($meta['updated_by_name'])
                                            · Por: <strong>{{ $meta['updated_by_name'] }}</strong>
                                        @endif
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('app.download.apk') }}" class="btn btn-sm btn-outline-primary">
                                        <i class="ri ri-download-2-line me-1"></i>Probar descarga
                                    </a>
                                    <form action="{{ route('admin.mobile-app.delete-apk') }}"
                                          method="POST"
                                          onsubmit="return confirm('¿Seguro que deseas eliminar el archivo APK actual del servidor? Los clientes no podrán descargarlo hasta subir otro.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="ri ri-delete-bin-line me-1"></i>Eliminar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($meta['is_external'])
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="ri ri-information-line me-1"></i>
                            Actualmente hay un <strong>enlace externo</strong> configurado; la descarga en <code>/app/descargar-apk</code> redirigirá allí hasta que lo borres.
                        </div>
                    @endif

                    {{-- Dropzone --}}
                    <input type="file" id="apkFileInput" accept=".apk,application/vnd.android.package-archive" class="d-none">
                    <div id="apkDropzone" class="apk-dropzone p-4 text-center">
                        <div class="mb-2">
                            <i class="ri ri-upload-cloud-2-line text-primary" style="font-size: 2.5rem;"></i>
                        </div>
                        <h6 class="fw-semibold mb-1">Arrastra tu archivo .apk aquí o haz clic para seleccionarlo</h6>
                        <p class="text-muted small mb-2">
                            Se validará automáticamente la firma ZIP y la existencia de <code>AndroidManifest.xml</code>.
                        </p>
                        <button type="button" id="apkBrowseBtn" class="btn btn-sm btn-primary">
                            <i class="ri ri-folder-open-line me-1"></i>Seleccionar APK
                        </button>
                    </div>

                    {{-- Selected file info & upload button --}}
                    <div id="apkSelectedPanel" class="d-none border rounded p-3 mt-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <div class="fw-semibold" id="apkSelectedName">—</div>
                                <div class="small text-muted" id="apkSelectedSize">—</div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" id="apkCancelBtn" class="btn btn-sm btn-outline-secondary d-none">
                                    <i class="ri ri-close-line me-1"></i>Cancelar
                                </button>
                                <button type="button" id="apkStartUploadBtn" class="btn btn-sm btn-success">
                                    <i class="ri ri-rocket-line me-1"></i>Publicar APK
                                </button>
                            </div>
                        </div>

                        <div id="apkProgressWrap" class="d-none mt-2">
                            <div class="progress mb-1" style="height: 10px;">
                                <div id="apkProgressBar"
                                     class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                                     role="progressbar"
                                     style="width: 0%;"
                                     aria-valuenow="0"
                                     aria-valuemin="0"
                                     aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between small text-muted">
                                <span id="apkProgressStatus">Preparando carga…</span>
                                <span id="apkProgressPct">0%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Metadata Form Card --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ri ri-settings-4-line text-primary me-1"></i>
                        Versión y metadatos de la app
                    </h5>
                    <small class="text-muted">
                        Estos valores se reflejan inmediatamente en <code>/app</code> y en <code>/api/v1/cliente/app-version</code>.
                    </small>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.mobile-app.settings') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Nombre visible</label>
                                <input type="text"
                                       id="name"
                                       name="name"
                                       value="{{ old('name', $meta['name']) }}"
                                       class="form-control @error('name') is-invalid @enderror"
                                       required
                                       maxlength="80">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="latest_version" class="form-label">Última versión visible</label>
                                <input type="text"
                                       id="latest_version"
                                       name="latest_version"
                                       value="{{ old('latest_version', $meta['latest_version']) }}"
                                       class="form-control @error('latest_version') is-invalid @enderror"
                                       placeholder="1.0.0"
                                       required
                                       maxlength="32">
                                <div class="form-text">Ej: <code>1.0.0</code>, <code>1.1.0</code>, <code>2.0.1</code>.</div>
                                @error('latest_version')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="latest_version_code" class="form-label">Código de versión (versionCode)</label>
                                <input type="number"
                                       id="latest_version_code"
                                       name="latest_version_code"
                                       value="{{ old('latest_version_code', $meta['latest_version_code']) }}"
                                       class="form-control @error('latest_version_code') is-invalid @enderror"
                                       min="1"
                                       max="999999"
                                       required>
                                <div class="form-text">Si es mayor al instalado en el teléfono, la app mostrará aviso de actualización.</div>
                                @error('latest_version_code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="min_supported_version_code" class="form-label">Versión mínima soportada</label>
                                <input type="number"
                                       id="min_supported_version_code"
                                       name="min_supported_version_code"
                                       value="{{ old('min_supported_version_code', $meta['min_supported_version_code']) }}"
                                       class="form-control @error('min_supported_version_code') is-invalid @enderror"
                                       min="1"
                                       max="999999"
                                       required>
                                <div class="form-text">Las apps con código menor recibirán aviso de <strong>actualización obligatoria</strong>.</div>
                                @error('min_supported_version_code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="release_notes" class="form-label">Notas de la versión (visible en /app y en la app)</label>
                                <textarea id="release_notes"
                                          name="release_notes"
                                          rows="3"
                                          class="form-control @error('release_notes') is-invalid @enderror"
                                          maxlength="2000"
                                          placeholder="Describe las novedades y mejoras de esta versión…">{{ old('release_notes', $meta['release_notes']) }}</textarea>
                                @error('release_notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="external_download_url" class="form-label">Enlace externo de descarga (opcional)</label>
                                <input type="url"
                                       id="external_download_url"
                                       name="external_download_url"
                                       value="{{ old('external_download_url', $meta['external_download_url']) }}"
                                       class="form-control @error('external_download_url') is-invalid @enderror"
                                       placeholder="https://github.com/theizerdev/credimoto/releases/download/..."
                                       maxlength="500">
                                <div class="form-text">Déjalo vacío para servir el archivo APK subido directamente en este servidor.</div>
                                @error('external_download_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="ri ri-save-line me-1"></i>Guardar configuración
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Right Column --}}
        <div class="col-lg-5 d-flex flex-column gap-4">
            {{-- QR & Links Card --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ri ri-qr-code-line text-primary me-1"></i>
                        Código QR y enlaces públicos
                    </h5>
                </div>
                <div class="card-body text-center">
                    <div class="qr-preview-box d-inline-block p-3 border rounded bg-white mb-3">
                        {!! $qrSvg !!}
                    </div>
                    <p class="small text-muted mb-3">
                        Imprime este código QR en tienda o envíalo a tus clientes para que descarguen la app en segundos.
                    </p>
                    <div class="d-grid gap-2 mb-3">
                        <a href="{{ route('app.download.qr') }}" download="credimoto-app-qr.svg" class="btn btn-outline-primary">
                            <i class="ri ri-download-line me-1"></i>Descargar QR imprimible (SVG)
                        </a>
                        <button type="button" class="btn btn-outline-secondary" data-copy-text="{{ $landingUrl }}" data-copy-label="Enlace /app copiado">
                            <i class="ri ri-link me-1"></i>Copiar enlace {{ $landingUrl }}
                        </button>
                        <a href="{{ $apiVersionUrl }}" target="_blank" rel="noopener" class="btn btn-outline-info">
                            <i class="ri ri-code-s-slash-line me-1"></i>Ver respuesta JSON de versión
                        </a>
                    </div>

                    @php
                        $whatsappText = "Descarga la app oficial {$meta['name']} (v{$meta['latest_version']}) desde aquí: {$landingUrl}";
                    @endphp
                    <div class="text-start border-top pt-3">
                        <label class="form-label small fw-semibold text-muted mb-1">Mensaje listo para WhatsApp</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" readonly value="{{ $whatsappText }}">
                            <button type="button"
                                    class="btn btn-success"
                                    data-copy-text="{{ $whatsappText }}"
                                    data-copy-label="Mensaje para WhatsApp copiado">
                                <i class="ri ri-whatsapp-line"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quick Workflow Card --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ri ri-list-check-3 text-primary me-1"></i>
                        Flujo rápido para publicar actualizaciones
                    </h5>
                </div>
                <div class="card-body">
                    <ol class="ps-3 mb-0 small d-flex flex-column gap-2">
                        <li>
                            <strong>Compila el APK firmado:</strong> ejecuta el workflow <code>Build Android APK (CrediMoto)</code> en GitHub Actions con un <code>version_code</code> entero mayor (ej: <code>1</code>, <code>2</code>, <code>3</code>).
                        </li>
                        <li>
                            <strong>Súbelo aquí:</strong> arrastra el <code>.apk</code> descargado al recuadro de carga y pulsa <strong>Publicar APK</strong>.
                        </li>
                        <li>
                            <strong>Actualiza la versión:</strong> guarda el mismo <code>version_code</code> y versión visible en el formulario para que las apps instaladas muestren el aviso de actualización automáticamente.
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const CHUNK_SIZE = 2 * 1024 * 1024; // 2 MB
            const UPLOAD_URL = @json(route('admin.mobile-app.upload-chunk'));
            const CSRF_TOKEN = @json(csrf_token());

            const dropzone = document.getElementById('apkDropzone');
            const fileInput = document.getElementById('apkFileInput');
            const browseBtn = document.getElementById('apkBrowseBtn');
            const selectedPanel = document.getElementById('apkSelectedPanel');
            const selectedName = document.getElementById('apkSelectedName');
            const selectedSize = document.getElementById('apkSelectedSize');
            const startBtn = document.getElementById('apkStartUploadBtn');
            const cancelBtn = document.getElementById('apkCancelBtn');
            const progressWrap = document.getElementById('apkProgressWrap');
            const progressBar = document.getElementById('apkProgressBar');
            const progressStatus = document.getElementById('apkProgressStatus');
            const progressPct = document.getElementById('apkProgressPct');
            const alertBox = document.getElementById('apkUploadAlert');

            let selectedFile = null;
            let abortController = null;
            let isUploading = false;

            function formatBytes(bytes) {
                if (!bytes || bytes <= 0) return '0 MB';
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            function makeUploadId() {
                if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                    return window.crypto.randomUUID();
                }
                return 'apk-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 14);
            }

            function showAlert(type, message) {
                alertBox.className = 'alert alert-' + type + ' alert-dismissible fade show mb-4';
                alertBox.innerHTML = '';
                const text = document.createElement('span');
                text.textContent = message;
                const close = document.createElement('button');
                close.type = 'button';
                close.className = 'btn-close';
                close.setAttribute('data-bs-dismiss', 'alert');
                close.setAttribute('aria-label', 'Cerrar');
                alertBox.appendChild(text);
                alertBox.appendChild(close);
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            function setSelectedFile(file) {
                if (!file) return;
                if (!file.name.toLowerCase().endsWith('.apk')) {
                    showAlert('danger', 'Solo se permiten archivos con extensión .apk.');
                    return;
                }
                if (file.size > 250 * 1024 * 1024) {
                    showAlert('danger', 'El archivo APK supera el límite máximo permitido de 250 MB.');
                    return;
                }
                selectedFile = file;
                selectedName.textContent = file.name;
                selectedSize.textContent = formatBytes(file.size) + ' · Listo para publicar';
                selectedPanel.classList.remove('d-none');
                progressWrap.classList.add('d-none');
                progressBar.style.width = '0%';
                progressPct.textContent = '0%';
            }

            browseBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (!isUploading) fileInput.click();
            });

            dropzone.addEventListener('click', function () {
                if (!isUploading) fileInput.click();
            });

            fileInput.addEventListener('change', function () {
                if (fileInput.files && fileInput.files[0]) {
                    setSelectedFile(fileInput.files[0]);
                }
            });

            ['dragenter', 'dragover'].forEach(function (evtName) {
                dropzone.addEventListener(evtName, function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (!isUploading) dropzone.classList.add('is-dragover');
                });
            });

            ['dragleave', 'drop'].forEach(function (evtName) {
                dropzone.addEventListener(evtName, function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.remove('is-dragover');
                });
            });

            dropzone.addEventListener('drop', function (e) {
                if (isUploading) return;
                const files = e.dataTransfer ? e.dataTransfer.files : null;
                if (files && files[0]) {
                    setSelectedFile(files[0]);
                }
            });

            cancelBtn.addEventListener('click', function () {
                if (abortController) {
                    abortController.abort();
                }
            });

            startBtn.addEventListener('click', async function () {
                if (!selectedFile || isUploading) return;

                isUploading = true;
                abortController = new AbortController();
                startBtn.disabled = true;
                browseBtn.disabled = true;
                cancelBtn.classList.remove('d-none');
                progressWrap.classList.remove('d-none');
                alertBox.classList.add('d-none');

                const uploadId = makeUploadId();
                const totalChunks = Math.max(1, Math.ceil(selectedFile.size / CHUNK_SIZE));
                let uploadedBytes = 0;

                try {
                    for (let i = 0; i < totalChunks; i++) {
                        const start = i * CHUNK_SIZE;
                        const end = Math.min(selectedFile.size, start + CHUNK_SIZE);
                        const blob = selectedFile.slice(start, end);

                        const formData = new FormData();
                        formData.append('upload_id', uploadId);
                        formData.append('chunk_index', String(i));
                        formData.append('total_chunks', String(totalChunks));
                        formData.append('original_name', selectedFile.name);
                        formData.append('chunk', blob, 'chunk_' + i + '.bin');

                        progressStatus.textContent = (i === totalChunks - 1)
                            ? 'Enviando último fragmento y validando APK…'
                            : 'Subiendo ' + formatBytes(uploadedBytes) + ' de ' + formatBytes(selectedFile.size) + '…';

                        const response = await fetch(UPLOAD_URL, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': CSRF_TOKEN,
                                'Accept': 'application/json',
                            },
                            body: formData,
                            signal: abortController.signal,
                        });

                        let data = {};
                        try {
                            data = await response.json();
                        } catch (_) {}

                        if (!response.ok) {
                            throw new Error(data.message || 'Error al subir el fragmento #' + (i + 1) + ' (HTTP ' + response.status + ').');
                        }

                        uploadedBytes = end;
                        const pct = Math.min(100, Math.round((uploadedBytes / selectedFile.size) * 100));
                        progressBar.style.width = pct + '%';
                        progressBar.setAttribute('aria-valuenow', String(pct));
                        progressPct.textContent = pct + '%';

                        if (data.status === 'completed') {
                            progressStatus.textContent = '¡APK publicado! Actualizando panel…';
                            showAlert('success', data.message || 'APK publicado correctamente en /app.');
                            setTimeout(function () {
                                window.location.reload();
                            }, 900);
                            return;
                        }
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') {
                        progressStatus.textContent = 'Carga cancelada.';
                        showAlert('warning', 'La subida del APK fue cancelada.');
                    } else {
                        progressStatus.textContent = 'Error durante la carga.';
                        showAlert('danger', (err && err.message) ? err.message : 'No se pudo completar la carga del APK.');
                    }
                } finally {
                    isUploading = false;
                    abortController = null;
                    startBtn.disabled = false;
                    browseBtn.disabled = false;
                    cancelBtn.classList.add('d-none');
                }
            });

            // Copy buttons
            document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    const text = btn.getAttribute('data-copy-text') || '';
                    const label = btn.getAttribute('data-copy-label') || 'Copiado';
                    try {
                        await navigator.clipboard.writeText(text);
                        showAlert('success', label + '.');
                    } catch (_) {
                        const tmp = document.createElement('textarea');
                        tmp.value = text;
                        document.body.appendChild(tmp);
                        tmp.select();
                        document.execCommand('copy');
                        document.body.removeChild(tmp);
                        showAlert('success', label + '.');
                    }
                });
            });
        })();
    </script>
    @endpush
</x-dynamic-component>
