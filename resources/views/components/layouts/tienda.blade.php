@props(['title' => 'Tienda de Motos · CrediMoto'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="Catálogo de motos disponibles con financiamiento flexible · Inversiones Danger 3000 C.A.">

    <link rel="icon" type="image/x-icon" href="/materialize/assets/img/favicon/favicon.ico" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="/materialize/assets/vendor/fonts/iconify-icons.css" />
    <link rel="stylesheet" href="/materialize/assets/vendor/css/core.css" />
    <link rel="stylesheet" href="/materialize/assets/css/demo.css" />

    @livewireStyles

    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
        }
        .tienda-navbar {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #e2e8f0;
        }
        .tienda-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #2563eb 100%);
            color: #ffffff;
        }
        .moto-card {
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            overflow: hidden;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
            background: #ffffff;
        }
        .moto-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px rgba(15, 23, 42, 0.08);
            border-color: #bfdbfe;
        }
        .moto-img-wrap {
            height: 210px;
            background: #f1f5f9;
            position: relative;
            overflow: hidden;
        }
        .moto-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .brand-pill {
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 0.42rem 0.95rem;
            transition: all 0.15s ease;
        }
        .brand-pill:hover {
            border-color: #2563eb;
            color: #2563eb;
        }
        .brand-pill.active {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }
    </style>
</head>
<body>
    @php
        $user = auth()->user();
        $panelUrl = null;
        if ($user) {
            if ($user->cliente_id) {
                $panelUrl = url('/cliente/app');
            } elseif ($user->id == 1 || $user->hasRole('Super Administrador')) {
                $panelUrl = url('/superadmin/dashboard');
            } else {
                $panelUrl = url('/admin/dashboard');
            }
        }
        $latestRate = \App\Models\ExchangeRate::latest('date')->latest('id')->first();
    @endphp

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top tienda-navbar py-3">
        <div class="container">
            <a href="{{ route('tienda.index') }}" class="navbar-brand d-flex align-items-center gap-2 text-decoration-none">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white" style="width: 40px; height: 40px;">
                    <i class="ri ri-motorbike-line ri-22px"></i>
                </span>
                <div>
                    <div class="fw-bold text-dark lh-1" style="font-size: 1.08rem;">CrediMoto</div>
                    <small class="text-muted" style="font-size: 0.72rem;">Inversiones Danger 3000 C.A.</small>
                </div>
            </a>

            <div class="d-flex align-items-center gap-2 ms-auto">
                @if($latestRate && $latestRate->usd_rate)
                    <span class="badge bg-label-success d-none d-md-inline-flex align-items-center gap-1 px-3 py-2 rounded-pill">
                        <i class="ri ri-exchange-dollar-line"></i>
                        BCV: Bs {{ number_format((float) $latestRate->usd_rate, 2, ',', '.') }}
                    </span>
                @endif

                @if($user)
                    <a href="{{ $panelUrl }}" class="btn btn-primary btn-sm px-3">
                        <i class="ri ri-dashboard-line me-1"></i> Mi Panel
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm px-3">
                            <i class="ri ri-logout-box-r-line me-1"></i> Salir
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm px-3">
                        <i class="ri ri-login-box-line me-1"></i> Iniciar sesión
                    </a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm px-3">
                        <i class="ri ri-user-add-line me-1"></i> Registrarse
                    </a>
                @endif
            </div>
        </div>
    </nav>

    <main>
        {{ $slot }}
    </main>

    <footer class="border-top bg-white mt-5 py-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small">
                © {{ date('Y') }} <strong>Inversiones Danger 3000 C.A.</strong> · Todos los derechos reservados.
            </div>
            <div class="d-flex gap-3 small">
                <a href="{{ route('login') }}" class="text-decoration-none text-muted">Portal de Clientes / Admin</a>
                <a href="{{ route('register') }}" class="text-decoration-none text-primary fw-semibold">Crear cuenta</a>
            </div>
        </div>
    </footer>

    <script src="/materialize/assets/vendor/libs/popper/popper.js"></script>
    <script src="/materialize/assets/vendor/js/bootstrap.js"></script>
    @livewireScripts
</body>
</html>
