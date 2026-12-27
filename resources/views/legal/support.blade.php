@extends('legal.layout')

@section('title', 'Soporte al Cliente')

@section('content')
    <h1>Soporte al Cliente</h1>
    <p class="meta">Aplicación: <strong>{{ $company['app_name'] }}</strong> · {{ $company['company_name'] }}</p>

    <p>
        ¿Tienes dudas sobre tu cuenta, tus cuotas, el reporte de un comprobante de pago o el funcionamiento de la aplicación?
        Nuestro equipo está disponible a través de los siguientes canales:
    </p>

    <div class="box box-info">
        <ul style="margin:0;">
            <li><strong>Correo de soporte:</strong> <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a></li>
            @if($company['phone'])
                <li>
                    <strong>Teléfono / WhatsApp:</strong>
                    @if($company['whatsapp_digits'])
                        <a href="https://wa.me/{{ $company['whatsapp_digits'] }}" target="_blank" rel="noopener noreferrer">{{ $company['phone'] }}</a>
                    @else
                        {{ $company['phone'] }}
                    @endif
                </li>
            @endif
            <li><strong>Dirección:</strong> {{ $company['address'] }}</li>
        </ul>
    </div>

    <h2>Preguntas frecuentes</h2>
    <h3>¿Cómo reporto un pago?</h3>
    <p>Inicia sesión en la app, entra en la pestaña <strong>Reportar</strong>, selecciona tu contrato, el método de pago (Pago Móvil o Transferencia) y adjunta la captura o foto de tu comprobante.</p>

    <h3>¿Cuánto tarda la verificación de un pago?</h3>
    <p>Los pagos reportados se verifican en horario hábil por nuestro equipo administrativo. Recibirás una notificación en la app cuando sea aprobado o si requiere corrección.</p>

    <h3>¿Cómo elimino mi cuenta?</h3>
    <p>Puedes hacerlo desde la app en <em>Perfil → Seguridad → Eliminar cuenta</em> o a través de la página <a href="{{ route('legal.delete-account') }}">Eliminar cuenta y datos</a>.</p>

    <h3>Enlaces legales</h3>
    <ul>
        <li><a href="{{ route('legal.privacy') }}">Política de Privacidad</a></li>
        <li><a href="{{ route('legal.terms') }}">Términos y Condiciones de Uso</a></li>
        <li><a href="{{ route('legal.delete-account') }}">Eliminación de Cuenta y Datos</a></li>
    </ul>
@endsection
