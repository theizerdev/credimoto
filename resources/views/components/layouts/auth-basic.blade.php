@props(['title' => 'Acceso'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
  class="layout-wide customizer-hide"
  dir="ltr"
  data-skin="default"
  data-bs-theme="light"
  data-assets-path="/materialize/assets/"
  data-template="vertical-menu-template">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name', 'CrediMoto') }}</title>
    <meta name="description" content="Sistema de gestión de ventas y financiamiento de motocicletas · Inversiones Danger 3000 C.A.">
    <meta name="robots" content="noindex, nofollow" />

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/images/favicon-48x48.png" />
    <link rel="apple-touch-icon" href="/images/favicon-192x192.png" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
      rel="stylesheet" />

    <link rel="stylesheet" href="/materialize/assets/vendor/fonts/iconify-icons.css" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="/materialize/assets/vendor/libs/node-waves/node-waves.css" />
    <link rel="stylesheet" href="/materialize/assets/vendor/css/core.css" />
    <link rel="stylesheet" href="/materialize/assets/css/demo.css" />
    <link rel="stylesheet" href="/materialize/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="/materialize/assets/vendor/css/pages/page-auth.css" />

    <!-- Helpers -->
    <script src="/materialize/assets/vendor/js/helpers.js"></script>
    <script src="/materialize/assets/js/config.js"></script>

    @livewireStyles

    <style>
      .moto-auth-cover {
        background: radial-gradient(circle at 18% 20%, rgba(115, 103, 240, 0.36), transparent 48%),
                    radial-gradient(circle at 85% 82%, rgba(102, 108, 255, 0.28), transparent 46%),
                    linear-gradient(145deg, #1d1f33 0%, #282a42 52%, #30334e 100%);
        color: #f8fafc;
        overflow: hidden;
      }
      .moto-auth-grid {
        position: absolute;
        inset: 0;
        background-image:
          linear-gradient(rgba(148, 163, 184, 0.06) 1px, transparent 1px),
          linear-gradient(90deg, rgba(148, 163, 184, 0.06) 1px, transparent 1px);
        background-size: 40px 40px;
        pointer-events: none;
      }
      .moto-glass-card {
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(12px);
        border-radius: 14px;
      }
      .moto-hero-ring {
        position: absolute;
        width: 420px;
        height: 420px;
        border-radius: 50%;
        border: 1px solid rgba(96, 165, 250, 0.16);
        pointer-events: none;
      }
      .moto-speed-line {
        height: 2px;
        border-radius: 999px;
        background: linear-gradient(90deg, transparent, rgba(96, 165, 250, 0.7), transparent);
      }
      .auth-cover-brand-dark .app-brand-text {
        color: #ffffff !important;
      }
      @media (max-width: 991.98px) {
        .auth-cover-brand-dark .app-brand-text {
          color: var(--bs-heading-color) !important;
        }
      }
    </style>
  </head>

  <body>
    <div class="authentication-wrapper authentication-cover">
      <!-- Marca superior izquierda unificada -->
      <a href="{{ route('home') }}" class="auth-cover-brand auth-cover-brand-dark d-flex align-items-center gap-2 text-decoration-none">
        <span class="app-brand-logo demo">
          <img src="/images/logo-danger3000-mark.png" alt="Inversiones Danger 3000 C.A." width="36" height="36" class="rounded-2 shadow-sm" style="object-fit: contain; background: #000;" />
        </span>
        <span class="app-brand-text demo fw-semibold">
          {{ config('app.name', 'CrediMoto') }}
        </span>
      </a>

      <div class="authentication-inner row m-0">
        <!-- Panel izquierdo corporativo alusivo al negocio de motos -->
        <div class="d-none d-lg-flex col-lg-7 col-xl-8 moto-auth-cover position-relative flex-column justify-content-between p-12">
          <div class="moto-auth-grid"></div>

          <!-- Espacio superior bajo la marca -->
          <div class="position-relative" style="z-index: 2; padding-top: 2.5rem;">
            <span class="badge rounded-pill px-3 py-2 fw-medium"
                  style="background: rgba(59, 130, 246, 0.18); color: #93c5fd; border: 1px solid rgba(96, 165, 250, 0.32);">
              <i class="ri ri-shield-check-line me-1"></i> Inversiones Danger 3000 C.A.
            </span>
          </div>

          <!-- Centro: Ilustración vectorial de motocicleta + mensaje principal -->
          <div class="position-relative d-flex flex-column align-items-center text-center my-auto px-4" style="z-index: 2;">
            <div class="position-relative d-flex align-items-center justify-content-center mb-6" style="width: 100%; max-width: 460px; height: 220px;">
              <div class="moto-hero-ring" style="width: 300px; height: 300px;"></div>
              <div class="moto-hero-ring" style="width: 220px; height: 220px; border-color: rgba(165, 157, 246, 0.25);"></div>

              <!-- Silueta estilizada de motocicleta moderna -->
              <svg viewBox="0 0 420 190" fill="none" xmlns="http://www.w3.org/2000/svg" class="position-relative" style="width: 100%; max-width: 370px; filter: drop-shadow(0 18px 28px rgba(115, 103, 240, 0.38));">
                <defs>
                  <linearGradient id="motoBodyGrad" x1="80" y1="30" x2="340" y2="140" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#A59DF6" />
                    <stop offset="55%" stop-color="#7367F0" />
                    <stop offset="100%" stop-color="#5A50C9" />
                  </linearGradient>
                  <linearGradient id="motoMetalGrad" x1="120" y1="80" x2="290" y2="145" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#E2E8F0" />
                    <stop offset="100%" stop-color="#64748B" />
                  </linearGradient>
                  <radialGradient id="motoHeadlight" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(332 62) scale(56 26)">
                    <stop offset="0%" stop-color="#E0E7FF" stop-opacity="0.78" />
                    <stop offset="100%" stop-color="#7367F0" stop-opacity="0" />
                  </radialGradient>
                </defs>

                <!-- Sombra suelo -->
                <ellipse cx="210" cy="170" rx="165" ry="9" fill="rgba(2, 6, 23, 0.65)" />

                <!-- Haz de luz del faro -->
                <path d="M318 58 L402 42 L402 84 L318 68 Z" fill="url(#motoHeadlight)" />

                <!-- Rueda trasera -->
                <circle cx="96" cy="128" r="42" fill="#0F172A" stroke="#334155" stroke-width="6" />
                <circle cx="96" cy="128" r="26" fill="none" stroke="#A59DF6" stroke-width="3" />
                <circle cx="96" cy="128" r="9" fill="#CBD5E1" />

                <!-- Rueda delantera -->
                <circle cx="322" cy="128" r="42" fill="#0F172A" stroke="#334155" stroke-width="6" />
                <circle cx="322" cy="128" r="26" fill="none" stroke="#A59DF6" stroke-width="3" />
                <circle cx="322" cy="128" r="9" fill="#CBD5E1" />

                <!-- Basculante y chasis metálico -->
                <path d="M96 128 L178 118 L244 120 L276 82 L196 86 L152 102" stroke="url(#motoMetalGrad)" stroke-width="7" stroke-linecap="round" stroke-linejoin="round" />

                <!-- Motor / bloque central -->
                <rect x="174" y="96" width="66" height="36" rx="8" fill="#1E293B" stroke="#94A3B8" stroke-width="2.5" />
                <line x1="184" y1="108" x2="230" y2="108" stroke="#64748B" stroke-width="2" />
                <line x1="184" y1="118" x2="226" y2="118" stroke="#64748B" stroke-width="2" />

                <!-- Escape -->
                <path d="M180 132 L120 138 L68 122" stroke="#CBD5E1" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" />

                <!-- Horquilla delantera -->
                <path d="M276 48 L322 128" stroke="#E2E8F0" stroke-width="7" stroke-linecap="round" />
                <path d="M266 56 L308 128" stroke="#94A3B8" stroke-width="3.5" stroke-linecap="round" />

                <!-- Manillar -->
                <path d="M268 44 L290 36 L252 44" stroke="#E2E8F0" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />

                <!-- Carenado / tanque principal -->
                <path d="M174 84 C194 56, 240 50, 286 64 L318 62 L302 90 L248 102 L182 96 Z" fill="url(#motoBodyGrad)" />

                <!-- Asiento -->
                <path d="M98 76 C126 74, 152 82, 182 84 L172 96 L112 92 L82 82 Z" fill="#0F172A" stroke="#475569" stroke-width="2" />

                <!-- Cola deportiva -->
                <path d="M62 72 L124 76 L110 88 L56 80 Z" fill="url(#motoBodyGrad)" />

                <!-- Guardafango delantero -->
                <path d="M286 102 C304 82, 336 80, 356 96" stroke="#7367F0" stroke-width="6" stroke-linecap="round" fill="none" />

                <!-- Faro delantero LED -->
                <ellipse cx="316" cy="64" rx="7" ry="10" fill="#EEF2FF" />
                <!-- Luz trasera -->
                <rect x="54" y="73" width="8" height="5" rx="2" fill="#EF4444" />
              </svg>
            </div>

            <div class="moto-speed-line mb-4" style="width: 140px;"></div>

            <h2 class="fw-bold text-white mb-2" style="max-width: 520px; letter-spacing: -0.02em;">
              Gestión integral de ventas y financiamiento de motos
            </h2>
            <p class="mb-0" style="color: #94a3b8; max-width: 470px; font-size: 0.94rem;">
              Controla tu inventario de unidades, emite contratos, valida reportes de pago y supervisa cuotas al día desde una sola plataforma.
            </p>
          </div>

          <!-- Pie: 3 pilares del sistema -->
          <div class="position-relative row g-3" style="z-index: 2;">
            <div class="col-4">
              <div class="moto-glass-card p-3 h-100">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <i class="ri ri-motorbike-line text-info ri-18px"></i>
                  <span class="fw-semibold text-white small">Inventario</span>
                </div>
                <div style="color: #94a3b8; font-size: 0.76rem;">
                  Unidades, seriales, fotos y stock por sucursal.
                </div>
              </div>
            </div>
            <div class="col-4">
              <div class="moto-glass-card p-3 h-100">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <i class="ri ri-file-list-3-line text-info ri-18px"></i>
                  <span class="fw-semibold text-white small">Contratos</span>
                </div>
                <div style="color: #94a3b8; font-size: 0.76rem;">
                  Planes por zona, inicial, cuotas y vencimientos.
                </div>
              </div>
            </div>
            <div class="col-4">
              <div class="moto-glass-card p-3 h-100">
                <div class="d-flex align-items-center gap-2 mb-1">
                  <i class="ri ri-exchange-dollar-line text-info ri-18px"></i>
                  <span class="fw-semibold text-white small">Pagos y BCV</span>
                </div>
                <div style="color: #94a3b8; font-size: 0.76rem;">
                  Verificación de reportes y recibos oficiales PDF.
                </div>
              </div>
            </div>
          </div>
        </div>
        <!-- /Panel izquierdo -->

        <!-- Panel derecho: Contenido de cada vista de autenticación -->
        <div class="d-flex col-12 col-lg-5 col-xl-4 align-items-center authentication-bg position-relative py-sm-12 px-8 px-sm-12 py-6">
          <div class="w-px-400 mx-auto pt-12 pt-lg-0">
            {{ $slot }}

            <div class="text-center mt-8 pt-4 border-top">
              <small class="text-body-secondary">
                © {{ date('Y') }} Inversiones Danger 3000 C.A. · Acceso restringido
              </small>
            </div>
          </div>
        </div>
        <!-- /Panel derecho -->
      </div>
    </div>

    <!-- Core JS -->
    <script src="/materialize/assets/vendor/libs/jquery/jquery.js"></script>
    <script src="/materialize/assets/vendor/libs/popper/popper.js"></script>
    <script src="/materialize/assets/vendor/js/bootstrap.js"></script>
    <script src="/materialize/assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="/materialize/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="/materialize/assets/vendor/libs/hammer/hammer.js"></script>
    <script src="/materialize/assets/vendor/js/menu.js"></script>
    <script src="/materialize/assets/js/main.js"></script>

    @stack('scripts')
    @livewireScripts
  </body>
</html>
