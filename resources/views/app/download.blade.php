<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Descargar {{ $meta['name'] }} — {{ $company['company_name'] }}</title>
    <meta name="description" content="Descarga oficial de {{ $meta['name'] }} para Android. Explora el catálogo de motos, simula tu financiamiento, consulta cuotas y reporta pagos.">
    <style>
        :root {
            --bg-dark: #060A17;
            --brand-blue: #002080;
            --brand-blue-light: #1D4ED8;
            --brand-yellow: #FFD600;
            --surface: #0F172A;
            --surface-2: #141E36;
            --border: rgba(148, 163, 184, 0.2);
            --text: #F8FAFC;
            --muted: #CBD5E1;
            --subtle: #94A3B8;
            --success: #22C55E;
            --warning-bg: rgba(255, 214, 0, 0.12);
            --warning-border: rgba(255, 214, 0, 0.45);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at 82% 8%, rgba(255, 214, 0, 0.12), transparent 36%),
                radial-gradient(circle at 18% 18%, rgba(0, 56, 204, 0.45), transparent 48%),
                linear-gradient(180deg, #060A17 0%, #09132B 45%, #060D20 100%);
            min-height: 100vh;
            line-height: 1.55;
        }
        .wrap {
            max-width: 1020px;
            margin: 0 auto;
            padding: 28px 20px 48px;
        }
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 32px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text);
        }
        .brand img {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #000000;
            border: 1px solid rgba(255, 214, 0, 0.35);
            object-fit: contain;
        }
        .brand strong { display: block; font-size: 1rem; line-height: 1.2; }
        .brand span { display: block; font-size: 0.78rem; color: var(--subtle); }
        .toplinks {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }
        .toplinks a {
            color: var(--muted);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .toplinks a:hover { color: var(--brand-yellow); }
        .hero {
            display: grid;
            grid-template-columns: 1.25fr 0.75fr;
            gap: 24px;
            align-items: stretch;
        }
        .card {
            background: rgba(15, 23, 42, 0.86);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 28px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--warning-bg);
            border: 1px solid var(--warning-border);
            color: var(--brand-yellow);
            border-radius: 999px;
            padding: 5px 14px;
            font-size: 0.74rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 16px;
        }
        h1 {
            margin: 0 0 12px;
            font-size: clamp(1.9rem, 4vw, 2.55rem);
            line-height: 1.12;
            letter-spacing: -0.02em;
        }
        .lead {
            margin: 0 0 22px;
            color: var(--muted);
            font-size: 1rem;
        }
        .cta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 800;
            font-size: 0.95rem;
            border: none;
            cursor: pointer;
            transition: transform 0.12s ease, opacity 0.12s ease;
        }
        .btn:hover { transform: translateY(-1px); opacity: 0.95; }
        .btn-primary {
            background: var(--brand-yellow);
            color: #0B1020;
            box-shadow: 0 10px 24px rgba(255, 214, 0, 0.22);
        }
        .btn-secondary {
            background: rgba(255, 255, 255, 0.08);
            color: var(--text);
            border: 1px solid var(--border);
        }
        .btn-whatsapp {
            background: #16A34A;
            color: #FFFFFF;
        }
        .btn-sm {
            padding: 10px 16px;
            font-size: 0.84rem;
            font-weight: 700;
        }
        .meta-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 18px;
            padding-top: 14px;
            border-top: 1px solid var(--border);
            font-size: 0.82rem;
            color: var(--subtle);
        }
        .meta-grid strong { color: var(--text); }
        .qr-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 14px;
        }
        .qr-box {
            background: #FFFFFF;
            padding: 14px;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
        }
        .qr-box svg {
            display: block;
            width: 210px;
            height: 210px;
        }
        .qr-card h2 { margin: 0; font-size: 1.08rem; }
        .qr-card p { margin: 0; font-size: 0.84rem; color: var(--muted); }
        .status-pending {
            background: var(--warning-bg);
            border: 1px solid var(--warning-border);
            color: #FEF08A;
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 0.88rem;
            margin-bottom: 16px;
        }
        .section {
            margin-top: 24px;
        }
        .section h2 {
            margin: 0 0 16px;
            font-size: 1.25rem;
        }
        .steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }
        .step {
            background: rgba(20, 30, 54, 0.8);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px;
        }
        .step-num {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--brand-yellow);
            color: #0B1020;
            font-weight: 900;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }
        .step h3 { margin: 0 0 6px; font-size: 0.96rem; }
        .step p { margin: 0; font-size: 0.85rem; color: var(--muted); }
        .features {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .features li {
            background: rgba(20, 30, 54, 0.65);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 0.88rem;
            color: var(--muted);
        }
        .features strong { color: var(--text); }
        .notes-box {
            margin-top: 14px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 0.84rem;
            color: var(--muted);
        }
        .security-note {
            margin-top: 16px;
            font-size: 0.8rem;
            color: var(--subtle);
        }
        footer {
            margin-top: 34px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            text-align: center;
            font-size: 0.8rem;
            color: var(--subtle);
        }
        footer a {
            color: var(--muted);
            text-decoration: none;
            margin: 0 8px;
        }
        footer a:hover { color: var(--brand-yellow); }
        @media (max-width: 820px) {
            .hero { grid-template-columns: 1fr; }
            .steps { grid-template-columns: 1fr; }
            .features { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="topbar">
        <a class="brand" href="{{ route('app.download.page') }}">
            <img src="{{ asset('images/credimoto-logo.png') }}" alt="Logo {{ $company['company_name'] }}">
            <div>
                <strong>{{ $meta['name'] }}</strong>
                <span>{{ $company['company_name'] }}</span>
            </div>
        </a>
        <div class="toplinks">
            <a href="{{ route('legal.privacy') }}">Privacidad</a>
            <a href="{{ route('legal.terms') }}">Términos</a>
            <a href="{{ route('legal.support') }}">Soporte</a>
        </div>
    </div>

    <div class="hero">
        <div class="card">
            <span class="pill">Descarga oficial Android</span>
            <h1>Lleva tu moto y tus cuotas en tu teléfono</h1>
            <p class="lead">
                Instala la aplicación oficial de <strong>{{ $company['company_name'] }}</strong> directamente desde nuestro servidor seguro.
                Sin intermediarios, con actualizaciones automáticas y todas las funciones habilitadas.
            </p>

            @if ($meta['apk_available'])
                <div class="cta-row">
                    <a class="btn btn-primary" href="{{ $meta['download_url'] }}">
                        ⬇ Descargar APK Android (v{{ $meta['latest_version'] }})
                    </a>
                    @if ($company['whatsapp_digits'])
                        <a class="btn btn-whatsapp" target="_blank" rel="noopener noreferrer"
                           href="https://wa.me/{{ $company['whatsapp_digits'] }}?text={{ rawurlencode('Hola, necesito ayuda para instalar la app ' . $meta['name'] . ': ' . $landingUrl) }}">
                            Ayuda por WhatsApp
                        </a>
                    @endif
                </div>
            @else
                <div class="status-pending">
                    <strong>Paquete en preparación.</strong> El archivo APK oficial se publicará en este mismo enlace en breve.
                    Mientras tanto, puedes contactar a soporte si necesitas asistencia.
                </div>
                @if ($company['whatsapp_digits'])
                    <div class="cta-row">
                        <a class="btn btn-whatsapp" target="_blank" rel="noopener noreferrer"
                           href="https://wa.me/{{ $company['whatsapp_digits'] }}?text={{ rawurlencode('Hola, quiero recibir el enlace de descarga de la app ' . $meta['name']) }}">
                            Solicitar por WhatsApp
                        </a>
                    </div>
                @endif
            @endif

            <div class="meta-grid">
                <span>Versión: <strong>v{{ $meta['latest_version'] }} ({{ $meta['latest_version_code'] }})</strong></span>
                <span>Requisito: <strong>Android 7.0+</strong></span>
                @if ($meta['apk_size_label'])
                    <span>Tamaño: <strong>{{ $meta['apk_size_label'] }}</strong></span>
                @endif
                @if ($meta['updated_label'])
                    <span>Actualizado: <strong>{{ $meta['updated_label'] }}</strong></span>
                @endif
                @if ($meta['sha256_short'])
                    <span title="{{ $meta['sha256'] }}">SHA-256: <strong>{{ $meta['sha256_short'] }}</strong></span>
                @endif
            </div>

            @if ($meta['release_notes'])
                <div class="notes-box">
                    <strong style="color: #FFFFFF;">Novedades de esta versión:</strong><br>
                    {{ $meta['release_notes'] }}
                </div>
            @endif
        </div>

        <div class="card qr-card">
            <h2>Escanea desde tu teléfono</h2>
            <p>Ideal para instalar rápido o imprimir y colocar en el mostrador de cada sucursal.</p>
            <div class="qr-box">
                {!! $qrSvg !!}
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:8px; justify-content:center;">
                <a class="btn btn-secondary btn-sm" href="{{ route('app.download.qr') }}" download="credimoto-app-qr.svg">
                    Descargar QR (SVG)
                </a>
                <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener noreferrer"
                   href="https://wa.me/?text={{ rawurlencode('Descarga la app oficial de ' . $company['company_name'] . ' aquí: ' . $landingUrl) }}">
                    Compartir enlace
                </a>
            </div>
            <p style="font-size:0.76rem; color:var(--subtle); word-break:break-all;">{{ $landingUrl }}</p>
        </div>
    </div>

    <div class="card section">
        <h2>Cómo instalar en 3 pasos sencillos</h2>
        <div class="steps">
            <div class="step">
                <div class="step-num">1</div>
                <h3>Descarga el archivo APK</h3>
                <p>Pulsa el botón amarillo <strong>Descargar APK Android</strong>. Si Chrome pregunta si deseas descargar el archivo, elige <strong>Descargar de todos modos</strong>.</p>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <h3>Permite la instalación</h3>
                <p>Abre el archivo descargado. Si Android lo solicita, toca <strong>Configuración</strong> y activa <strong>Permitir desde esta fuente</strong> (solo la primera vez).</p>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <h3>Instala e inicia sesión</h3>
                <p>Pulsa <strong>Instalar</strong>, abre <strong>{{ $meta['name'] }}</strong> e ingresa con tu cédula, usuario o correo. La app te avisará cuando haya una nueva versión.</p>
            </div>
        </div>
        <p class="security-note">
            🔒 Aplicación firmada digitalmente con el certificado oficial de <strong>{{ $company['company_name'] }}</strong>.
            Si el navegador muestra el aviso estándar de Android para archivos descargados fuera de Play Store, es completamente normal: solo verifica que la dirección sea <strong>{{ parse_url($landingUrl, PHP_URL_HOST) }}</strong>.
        </p>
    </div>

    <div class="card section">
        <h2>Todo lo que puedes hacer en la app</h2>
        <ul class="features">
            <li><strong>Catálogo de motos:</strong> modelos disponibles con fotos, especificaciones y tasa BCV del día.</li>
            <li><strong>Simulador por estado:</strong> 0% inicial a 12 meses o Con Inicial (Distrito Capital, Vargas y Miranda).</li>
            <li><strong>Contratos y cuotas:</strong> revisa tu cronograma, vencimientos y progreso en USD y bolívares.</li>
            <li><strong>Reportar pagos y recibos:</strong> envía Pago Móvil o transferencia con comprobante y descarga recibos PDF.</li>
            <li><strong>Seguridad biométrica:</strong> inicia sesión con huella o reconocimiento facial y gestiona tus sesiones.</li>
            <li><strong>Personalización:</strong> modo claro, modo oscuro y selector de color desde tu perfil.</li>
        </ul>
    </div>

    <footer>
        <div style="margin-bottom:8px;">
            <a href="{{ route('legal.privacy') }}">Política de Privacidad</a> ·
            <a href="{{ route('legal.terms') }}">Términos y Condiciones</a> ·
            <a href="{{ route('legal.delete-account') }}">Eliminar Cuenta</a> ·
            <a href="{{ route('legal.support') }}">Soporte</a>
        </div>
        © {{ date('Y') }} {{ $company['company_name'] }}@if($company['rif']) · RIF: {{ $company['rif'] }}@endif · {{ $meta['name'] }}
    </footer>
</div>
</body>
</html>
