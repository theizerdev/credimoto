@extends('legal.layout')

@section('title', 'Política de Privacidad')

@section('content')
    <h1>Política de Privacidad</h1>
    <p class="meta">Última actualización: 27 de diciembre de 2026 · Aplicación: <strong>{{ $company['app_name'] }}</strong> (<code>com.credimoto.clientes</code>)</p>

    <p>
        En <strong>{{ $company['company_name'] }}</strong>@if($company['rif']) (RIF: {{ $company['rif'] }})@endif,
        respetamos tu privacidad y nos comprometemos a proteger los datos personales que nos confías al utilizar
        la aplicación móvil <strong>{{ $company['app_name'] }}</strong> y los servicios asociados en
        <a href="{{ $company['website'] }}">{{ $company['website'] }}</a>.
    </p>

    <h2>1. Responsable del tratamiento</h2>
    <ul>
        <li><strong>Razón social:</strong> {{ $company['company_name'] }}</li>
        @if($company['rif'])
            <li><strong>RIF:</strong> {{ $company['rif'] }}</li>
        @endif
        <li><strong>Dirección:</strong> {{ $company['address'] }}</li>
        <li><strong>Correo electrónico de contacto:</strong> <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a></li>
        @if($company['phone'])
            <li><strong>Teléfono / WhatsApp:</strong> {{ $company['phone'] }}</li>
        @endif
    </ul>

    <h2>2. Datos personales que recopilamos</h2>
    <p>Solo recopilamos los datos estrictamente necesarios para brindarte acceso al catálogo de motocicletas, gestionar tu contrato de compra financiada y verificar tus pagos:</p>
    <table>
        <thead>
            <tr>
                <th>Categoría</th>
                <th>Datos</th>
                <th>Finalidad</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Identificación y cuenta</td>
                <td>Nombre, apellido, tipo y número de documento (cédula/RIF/pasaporte), nombre de usuario y contraseña cifrada.</td>
                <td>Crear tu cuenta, autenticarte y emitir contratos/recibos a tu nombre.</td>
            </tr>
            <tr>
                <td>Contacto y ubicación declarada</td>
                <td>Correo electrónico, número de teléfono, estado, ciudad y dirección escrita por el usuario.</td>
                <td>Comunicaciones de servicio, soporte y aplicación de planes comerciales según tu zona. No accedemos a tu GPS en tiempo real.</td>
            </tr>
            <tr>
                <td>Información financiera comercial</td>
                <td>Contratos de financiamiento de motos, cronograma de cuotas, pagos realizados, referencia bancaria, banco de origen, fecha y monto del reporte de pago.</td>
                <td>Administrar tu financiamiento, conciliar tus pagos y generar recibos en PDF.</td>
            </tr>
            <tr>
                <td>Fotos / Comprobantes</td>
                <td>Imágenes que tú seleccionas voluntariamente con el selector del sistema o capturas con la cámara.</td>
                <td>Adjuntar y verificar comprobantes de pago móvil o transferencia.</td>
            </tr>
            <tr>
                <td>Dispositivo y notificaciones</td>
                <td>Modelo/nombre del dispositivo, plataforma (Android/iOS), versión de la app y token de notificaciones push (Expo/FCM).</td>
                <td>Enviar avisos de estado de pagos, vencimientos y gestión de sesiones activas.</td>
            </tr>
            <tr>
                <td>Biometría (opcional)</td>
                <td>Identificador aleatorio de dispositivo y clave secreta cifrada con hash.</td>
                <td>La huella digital o reconocimiento facial se procesa <strong>exclusivamente en el hardware seguro de tu teléfono</strong>. Nunca recibimos ni almacenamos datos biométricos reales.</td>
            </tr>
        </tbody>
    </table>

    <h2>3. Permisos de la aplicación</h2>
    <ul>
        <li><strong>Cámara:</strong> únicamente cuando presionas "Tomar foto" para fotografiar un comprobante de pago.</li>
        <li><strong>Selector de fotos del sistema:</strong> únicamente cuando eliges una imagen de comprobante desde tu galería, sin solicitar acceso masivo a tus archivos multimedia.</li>
        <li><strong>Notificaciones:</strong> opcional, para recibir alertas de aprobación/rechazo de pagos y recordatorios de cuotas.</li>
        <li><strong>Biometría:</strong> opcional, para desbloquear tu sesión localmente con huella o Face ID.</li>
    </ul>

    <h2>4. Uso de datos, publicidad y terceros</h2>
    <div class="box box-info">
        <strong>No vendemos tus datos personales</strong>, no mostramos anuncios de terceros y no compartimos tu información con redes publicitarias ni corredores de datos.
    </div>
    <p>Solo compartimos datos técnicos mínimos con proveedores de infraestructura necesarios para operar el servicio:</p>
    <ul>
        <li><strong>Expo Push Notification Service / Firebase Cloud Messaging (Google):</strong> entrega técnica de notificaciones push mediante token de dispositivo.</li>
        <li><strong>Servicios de alojamiento y base de datos propios:</strong> servidores protegidos con HTTPS/TLS donde se aloja el sistema de {{ $company['company_name'] }}.</li>
        <li><strong>Autoridades competentes:</strong> únicamente cuando exista una obligación legal o requerimiento judicial formal.</li>
    </ul>

    <h2>5. Seguridad de la información</h2>
    <ul>
        <li>Toda la comunicación entre la aplicación móvil y nuestros servidores se realiza mediante <strong>HTTPS/TLS</strong>.</li>
        <li>Las contraseñas y claves biométricas de dispositivo se almacenan con algoritmos de hash seguros (bcrypt / SHA-256).</li>
        <li>En el dispositivo móvil, los tokens de sesión y credenciales se guardan en almacenamiento seguro cifrado (Android Keystore / SecureStore).</li>
    </ul>

    <h2>6. Retención y eliminación de datos</h2>
    <p>
        Conservamos tus datos mientras mantengas una cuenta activa o una relación contractual vigente.
        Puedes solicitar la eliminación de tu cuenta en cualquier momento desde la app
        (<em>Perfil → Seguridad → Eliminar cuenta</em>) o desde nuestra página web oficial:
    </p>
    <p>
        <a class="btn btn-danger" href="{{ route('legal.delete-account') }}">Solicitar eliminación de cuenta y datos</a>
    </p>
    <ul>
        <li><strong>Eliminación inmediata:</strong> tokens de sesión, tokens de notificaciones push, notificaciones internas y autorizaciones biométricas.</li>
        <li><strong>Si no tienes contratos registrados:</strong> tus datos personales de perfil y acceso se anonimizan y eliminan de forma inmediata.</li>
        <li><strong>Si tienes contratos o pagos registrados:</strong> tu acceso a la app se cierra de inmediato, pero los registros contractuales, recibos y comprobantes se conservan por obligación legal, fiscal y contable por hasta <strong>5 años</strong> conforme a la legislación vigente.</li>
    </ul>

    <h2>7. Derechos del usuario y menores de edad</h2>
    <p>
        La aplicación está dirigida exclusivamente a personas mayores de <strong>18 años</strong>. No recopilamos intencionalmente datos de menores.
        Puedes acceder, actualizar o rectificar tus datos desde la sección <em>Perfil</em> de la app o escribiéndonos a
        <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a>.
    </p>

    <h2>8. Cambios a esta política</h2>
    <p>
        Podemos actualizar esta Política de Privacidad para reflejar mejoras técnicas o cambios normativos.
        La versión vigente siempre estará publicada en esta misma URL con su fecha de actualización.
    </p>
@endsection
