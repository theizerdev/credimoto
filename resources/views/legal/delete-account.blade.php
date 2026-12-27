@extends('legal.layout')

@section('title', 'Eliminar Cuenta y Datos')

@section('content')
    <h1>Eliminar Cuenta y Datos Personales</h1>
    <p class="meta">Aplicación: <strong>{{ $company['app_name'] }}</strong> · Responsable: {{ $company['company_name'] }}</p>

    @if (session('deletion_result'))
        @php $result = session('deletion_result'); @endphp
        <div class="box box-success" role="status">
            <strong>Solicitud procesada correctamente.</strong><br>
            {{ $result['message'] }}
        </div>
    @endif

    @if ($errors->any())
        <div class="box box-danger" role="alert">
            <strong>No se pudo completar la solicitud:</strong>
            <ul style="margin:6px 0 0;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <p>
        Puedes eliminar tu cuenta de usuario de <strong>{{ $company['app_name'] }}</strong> de dos formas:
    </p>

    <h2>Opción 1: Directamente desde la aplicación móvil</h2>
    <ol>
        <li>Abre <strong>{{ $company['app_name'] }}</strong> e inicia sesión.</li>
        <li>Ve a la pestaña <strong>Perfil</strong> → pestaña <strong>Seguridad</strong>.</li>
        <li>Toca el botón <strong>Eliminar cuenta</strong>.</li>
        <li>Ingresa tu contraseña actual y confirma la eliminación.</li>
    </ol>

    <h2>Opción 2: Solicitud web (si ya desinstalaste la app)</h2>
    <p>Completa el siguiente formulario con las credenciales de tu cuenta de cliente para procesar la eliminación de forma inmediata:</p>

    <form method="POST" action="{{ route('legal.delete-account.submit') }}">
        @csrf
        <div class="field">
            <label for="login">Cédula, usuario o correo electrónico</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autocomplete="username" placeholder="Ej: 20123456 o correo@ejemplo.com">
            @error('login')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="password">Contraseña actual</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Tu contraseña">
            @error('password')
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="reason">Motivo (opcional)</label>
            <textarea id="reason" name="reason" rows="3" maxlength="500" placeholder="Cuéntanos brevemente por qué deseas eliminar tu cuenta">{{ old('reason') }}</textarea>
        </div>

        <div class="checkbox-row">
            <input id="confirm_deletion" name="confirm_deletion" type="checkbox" value="1" required>
            <label for="confirm_deletion">
                Confirmo que deseo eliminar permanentemente mi cuenta de acceso a <strong>{{ $company['app_name'] }}</strong> y entiendo que esta acción no se puede deshacer.
            </label>
        </div>

        <button type="submit" class="btn btn-danger">Eliminar mi cuenta definitivamente</button>
    </form>

    <h2>¿Qué datos se eliminan y qué datos se conservan?</h2>
    <table>
        <thead>
            <tr>
                <th>Tipo de datos</th>
                <th>Acción</th>
                <th>Plazo</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Tokens de sesión, dispositivos autorizados (biometría), tokens de notificaciones push y notificaciones internas</td>
                <td>Eliminados permanentemente</td>
                <td>Inmediato</td>
            </tr>
            <tr>
                <td>Datos personales de acceso y perfil (si <strong>NO</strong> tienes contratos)</td>
                <td>Anonimizados y cuenta eliminada</td>
                <td>Inmediato</td>
            </tr>
            <tr>
                <td>Contratos de financiamiento de motocicletas, plan de pagos, recibos y comprobantes (si tienes contratos históricos o activos)</td>
                <td>Conservados únicamente para cumplimiento legal, fiscal, contable y gestión contractual</td>
                <td>Hasta 5 años o hasta culminar obligaciones vigentes</td>
            </tr>
        </tbody>
    </table>

    <div class="box">
        Si no recuerdas tu contraseña o necesitas asistencia manual para ejercer tus derechos sobre tus datos,
        escríbenos a <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a> indicando tu nombre completo y número de documento.
        Responderemos en un plazo máximo de 72 horas hábiles.
    </div>
@endsection
