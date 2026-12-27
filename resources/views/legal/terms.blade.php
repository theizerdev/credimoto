@extends('legal.layout')

@section('title', 'Términos y Condiciones de Uso')

@section('content')
    <h1>Términos y Condiciones de Uso</h1>
    <p class="meta">Última actualización: 27 de diciembre de 2026 · Aplicación: <strong>{{ $company['app_name'] }}</strong></p>

    <p>
        Al descargar, registrarte o utilizar la aplicación móvil <strong>{{ $company['app_name'] }}</strong>,
        operada por <strong>{{ $company['company_name'] }}</strong>@if($company['rif']) (RIF: {{ $company['rif'] }})@endif,
        aceptas estos Términos y Condiciones de Uso.
    </p>

    <h2>1. Naturaleza del servicio</h2>
    <div class="box box-info">
        <strong>Importante:</strong> {{ $company['app_name'] }} es un portal comercial de venta y financiamiento directo de motocicletas de
        <strong>{{ $company['company_name'] }}</strong>. <strong>NO ofrecemos préstamos personales en efectivo</strong>, créditos rotativos ni intermediación financiera con terceros.
    </div>
    <p>A través de la aplicación puedes:</p>
    <ul>
        <li>Explorar el catálogo de motocicletas disponibles por sucursal.</li>
        <li>Simular y solicitar planes comerciales de compra a cuotas según tu estado de residencia.</li>
        <li>Consultar tus contratos, cronograma de pagos, estado de cuenta y recibos en PDF.</li>
        <li>Reportar comprobantes de pago móvil o transferencia bancaria (según tu plan) y recibir notificaciones del estado de verificación.</li>
    </ul>

    <h2>2. Condiciones comerciales de financiamiento (transparencia)</h2>
    <p>Nuestros planes de financiamiento directo para la adquisición de motocicletas aplican con las siguientes condiciones generales (sujetas a disponibilidad, verificación documental y políticas vigentes al momento de contratar):</p>
    <ul>
        <li><strong>Tasa de interés anual:</strong> 0% de interés comercial sobre el saldo financiado.</li>
        <li><strong>Plazos disponibles:</strong> entre <strong>30 semanas (7.5 meses)</strong> y <strong>48 semanas (12 meses)</strong>, con frecuencia quincenal o mensual según la zona del cliente.</li>
        <li><strong>Distrito Capital, Vargas (La Guaira) y Miranda:</strong> puedes elegir entre <strong>0% de inicial</strong> (12 meses / 48 semanas) o <strong>Con Inicial</strong> del 40% o 50% (30 semanas / 7.5 meses, con pagos en Divisas Efectivo USD directamente en la oficina de la empresa).</li>
        <li><strong>Demás estados del país:</strong> financiamiento de <strong>12 meses (48 semanas) con 0% de inicial</strong> en 24 cuotas quincenales o 12 cuotas mensuales, pagaderas vía Pago Móvil o transferencia bancaria a tasa oficial BCV vigente.</li>
    </ul>

    <div class="box">
        <strong>Ejemplo representativo:</strong><br>
        Para una motocicleta con precio de venta de <strong>$1.200,00 USD</strong> en el Plan Interior (12 meses, 0% inicial, 0% interés):
        <ul>
            <li>Monto financiado: $1.200,00 USD</li>
            <li>Tasa de interés / APR: 0%</li>
            <li>Cuotas: 12 cuotas mensuales de $100,00 USD (o 24 cuotas quincenales de $50,00 USD)</li>
            <li>Total a pagar: $1.200,00 USD (equivalente en bolívares a tasa BCV al momento de cada pago)</li>
        </ul>
    </div>

    <h2>3. Registro, veracidad y seguridad de la cuenta</h2>
    <ul>
        <li>Debes ser mayor de <strong>18 años</strong> y proporcionar datos veraces y actualizados (nombre, documento de identidad, correo y teléfono).</li>
        <li>Eres responsable de mantener la confidencialidad de tu contraseña y de cualquier actividad realizada desde tus sesiones activas.</li>
        <li>Puedes revocar sesiones en otros dispositivos desde <em>Perfil → Sesiones</em> en cualquier momento.</li>
    </ul>

    <h2>4. Reportes de pago y verificación</h2>
    <p>
        Todo reporte de pago enviado desde la app queda en estado <strong>pendiente</strong> hasta ser verificado y conciliado
        por el equipo administrativo de {{ $company['company_name'] }}. Los comprobantes falsos, alterados o duplicados
        serán rechazados y pueden ocasionar la suspensión de la cuenta.
    </p>

    <h2>5. Eliminación de cuenta</h2>
    <p>
        Puedes solicitar la eliminación de tu cuenta en cualquier momento desde la app o en
        <a href="{{ route('legal.delete-account') }}">{{ route('legal.delete-account') }}</a>.
        La eliminación de la cuenta móvil no extingue obligaciones económicas ni contratos vigentes suscritos con {{ $company['company_name'] }}.
    </p>

    <h2>6. Soporte y contacto</h2>
    <p>
        Para dudas sobre estos términos, contáctanos en <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a>
        o visita nuestra sección de <a href="{{ route('legal.support') }}">Soporte</a>.
    </p>
@endsection
