<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Información Legal') — {{ $company['app_name'] }}</title>
    <style>
        :root {
            --primary: #7367F0;
            --primary-dark: #5E50EE;
            --danger: #DC2626;
            --danger-bg: #FEF2F2;
            --danger-border: #FECACA;
            --success: #16A34A;
            --success-bg: #F0FDF4;
            --success-border: #BBF7D0;
            --text: #2F3349;
            --muted: #6D6B77;
            --border: #E6E6E8;
            --bg: #F8F7FA;
            --card: #FFFFFF;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }
        header {
            background: var(--card);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .header-inner {
            max-width: 880px;
            margin: 0 auto;
            padding: 14px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .brand {
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: var(--text);
        }
        .brand strong { font-size: 1.05rem; color: var(--primary); }
        .brand span { font-size: 0.78rem; color: var(--muted); }
        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        nav a {
            text-decoration: none;
            color: var(--muted);
            font-size: 0.85rem;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 8px;
            transition: background 0.15s, color 0.15s;
        }
        nav a:hover, nav a.active {
            background: #EEEDFD;
            color: var(--primary);
        }
        main {
            max-width: 880px;
            margin: 28px auto;
            padding: 0 20px 40px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 2px 10px rgba(47, 51, 73, 0.04);
        }
        h1 { margin: 0 0 8px; font-size: 1.65rem; line-height: 1.25; }
        h2 { margin: 26px 0 10px; font-size: 1.15rem; color: var(--text); border-bottom: 1px solid var(--border); padding-bottom: 6px; }
        h3 { margin: 18px 0 6px; font-size: 1rem; }
        p { margin: 0 0 12px; font-size: 0.95rem; }
        ul, ol { margin: 0 0 14px; padding-left: 22px; font-size: 0.95rem; }
        li { margin-bottom: 6px; }
        .meta { color: var(--muted); font-size: 0.85rem; margin-bottom: 20px; }
        .box {
            border-radius: 10px;
            padding: 14px 16px;
            margin: 16px 0;
            font-size: 0.92rem;
            border: 1px solid var(--border);
            background: #FAFAFC;
        }
        .box-info { background: #F4F3FE; border-color: #D7D3FA; }
        .box-danger { background: var(--danger-bg); border-color: var(--danger-border); color: #991B1B; }
        .box-success { background: var(--success-bg); border-color: var(--success-border); color: #166534; }
        .btn {
            display: inline-block;
            padding: 11px 20px;
            border-radius: 10px;
            border: none;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary { background: var(--primary); color: #FFFFFF; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-danger { background: var(--danger); color: #FFFFFF; }
        .btn-danger:hover { background: #B91C1C; }
        .field { margin-bottom: 14px; }
        .field label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 5px; }
        .field input[type="text"],
        .field input[type="password"],
        .field textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #D1D1D6;
            border-radius: 8px;
            font-size: 0.95rem;
            font-family: inherit;
        }
        .field input:focus, .field textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(115, 103, 240, 0.15);
        }
        .checkbox-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 14px 0 18px;
            font-size: 0.9rem;
        }
        .checkbox-row input { margin-top: 4px; width: 17px; height: 17px; }
        .error-text { color: var(--danger); font-size: 0.82rem; margin-top: 4px; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0 18px;
            font-size: 0.9rem;
        }
        th, td {
            border: 1px solid var(--border);
            padding: 9px 11px;
            text-align: left;
            vertical-align: top;
        }
        th { background: #F4F3F8; font-weight: 700; }
        footer {
            max-width: 880px;
            margin: 0 auto 36px;
            padding: 0 20px;
            font-size: 0.82rem;
            color: var(--muted);
            text-align: center;
        }
        @media (max-width: 600px) {
            .card { padding: 20px; }
            h1 { font-size: 1.38rem; }
            table { display: block; overflow-x: auto; }
        }
    </style>
</head>
<body>
<header>
    <div class="header-inner">
        <a class="brand" href="{{ route('legal.privacy') }}">
            <strong>{{ $company['app_name'] }}</strong>
            <span>{{ $company['company_name'] }}</span>
        </a>
        <nav aria-label="Navegación legal">
            <a href="{{ route('legal.privacy') }}" class="{{ request()->routeIs('legal.privacy') ? 'active' : '' }}">Privacidad</a>
            <a href="{{ route('legal.terms') }}" class="{{ request()->routeIs('legal.terms') ? 'active' : '' }}">Términos</a>
            <a href="{{ route('legal.delete-account') }}" class="{{ request()->routeIs('legal.delete-account*') ? 'active' : '' }}">Eliminar Cuenta</a>
            <a href="{{ route('legal.support') }}" class="{{ request()->routeIs('legal.support') ? 'active' : '' }}">Soporte</a>
        </nav>
    </div>
</header>

<main>
    <div class="card">
        @yield('content')
    </div>
</main>

<footer>
    © {{ date('Y') }} {{ $company['company_name'] }}@if($company['rif']) · RIF: {{ $company['rif'] }}@endif · {{ $company['app_name'] }}
</footer>
</body>
</html>
