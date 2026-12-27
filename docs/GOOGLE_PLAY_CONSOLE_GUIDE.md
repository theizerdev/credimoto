# Guía de Publicación en Google Play Console — CrediMoto Clientes

Esta guía resume todo lo implementado en el proyecto y los pasos exactos para completar el envío y aprobación de **CrediMoto Clientes** (`com.credimoto.clientes`) en **Google Play Console**.

---

## 1. Requisitos previos de la cuenta de Google Play

- [ ] Cuenta de Google Play Console activa (pago único de \$25 USD).
- [ ] **Verificación de identidad** completada:
  - Si es **cuenta de organización** (recomendado para Inversiones Danger 3000 C.A.): número **D-U-N-S**, documento constitutivo/RIF y verificación de dominio/correo corporativo.
  - Si es **cuenta personal** creada después de noviembre de 2023: Google exige una **prueba cerrada con al menos 12 testers registrados de forma continua durante 14 días** antes de habilitar Producción.
- [ ] Desplegar los cambios de Laravel en el servidor de producción (`https://inversionesdanger3000.com`) para que las rutas públicas legales y el endpoint `DELETE /api/v1/cliente/me` respondan en vivo con HTTPS.

---

## 2. URLs públicas obligatorias (ya implementadas en Laravel)

Una vez desplegado el backend en producción, verifica que todas devuelvan **HTTP 200 sin iniciar sesión**:

| Propósito en Play Console | URL |
|---|---|
| **Política de privacidad** | `https://inversionesdanger3000.com/privacidad` |
| **Términos y condiciones** | `https://inversionesdanger3000.com/terminos` |
| **Eliminación de cuenta y datos** | `https://inversionesdanger3000.com/eliminar-cuenta` |
| **Soporte al cliente** | `https://inversionesdanger3000.com/soporte` |

> También se configuraron redirecciones 301 desde `/politica-de-privacidad` y `/terminos-y-condiciones`.

---

## 3. Textos para la ficha de Play Store (listos para copiar y pegar)

### Nombre de la app (máx. 30 caracteres)
```
CrediMoto Clientes
```
*(18 caracteres)*

### Descripción breve (máx. 80 caracteres)
```
Consulta tus motos, cuotas, estado de cuenta y reporta tus pagos fácilmente.
```
*(76 caracteres)*

### Descripción completa (máx. 4000 caracteres)
```
CrediMoto Clientes es la aplicación oficial de Inversiones Danger 3000 C.A. para gestionar la compra financiada de tu motocicleta de forma rápida, clara y segura.

¿Qué puedes hacer en la app?
• Explorar el catálogo de motocicletas disponibles por sucursal.
• Simular planes comerciales de compra financiada según tu estado.
• Consultar tus contratos activos, saldo pendiente y progreso de cuotas.
• Revisar la tasa oficial BCV vigente y tu historial de pagos.
• Reportar comprobantes de Pago Móvil o transferencia adjuntando foto o captura.
• Descargar tus recibos de pago en formato PDF.
• Recibir notificaciones sobre la aprobación o estado de tus pagos y vencimientos.
• Proteger tu cuenta con acceso biométrico (huella / reconocimiento facial) y control de sesiones activas.

Transparencia comercial (sin préstamos en efectivo)
CrediMoto Clientes es exclusivamente un portal comercial de financiamiento directo para la adquisición de motocicletas de Inversiones Danger 3000 C.A. NO ofrecemos préstamos personales en efectivo ni créditos rotativos.
• Tasa de interés anual: 0% de interés comercial sobre el saldo financiado.
• Plazos disponibles: entre 30 semanas (7.5 meses) y 48 semanas (12 meses), con cuotas quincenales o mensuales según la zona del cliente.
• Ejemplo representativo (Plan Interior, 12 meses, 0% inicial): motocicleta de $1.200,00 USD financiada en 12 cuotas mensuales de $100,00 USD (o 24 cuotas quincenales de $50,00 USD), 0% interés, total a pagar $1.200,00 USD (equivalente en bolívares a tasa BCV al momento de cada pago).

Privacidad y control de tu cuenta
Puedes eliminar tu cuenta de acceso en cualquier momento desde la app (Perfil → Seguridad → Eliminar cuenta) o desde nuestra página web oficial: https://inversionesdanger3000.com/eliminar-cuenta.

Soporte
Correo: soporte@inversionesdanger3000.com
Centro de soporte: https://inversionesdanger3000.com/soporte
```

---

## 4. Activos gráficos

| Activo | Requisito Play Store | Estado en el repositorio |
|---|---|---|
| Ícono de la app | PNG 512 × 512 px | ✅ Listo: `mobile/assets/google-play/play-store-icon-512x512.png` |
| Gráfico de funciones | PNG/JPG 1024 × 500 px | ✅ Listo: `mobile/assets/google-play/feature-graphic-1024x500.png` |
| Ícono de notificación Android | PNG 96 × 96 px monocromo | ✅ Configurado: `mobile/assets/google-play/notification-icon-96.png` |
| Capturas de pantalla de teléfono | Mín. 2 (recomendado 4–6), 9:16, 1080 × 1920 px o similar | ⏳ **Pendiente:** tomar capturas reales en dispositivo/emulador |

Capturas recomendadas:
1. Catálogo de motocicletas.
2. Detalle de moto con simulador de financiamiento.
3. Resumen de cuenta / estado de cuotas.
4. Reportar pago con comprobante.
5. Historial de contratos y recibos.

---

## 5. Declaraciones obligatorias en "Contenido de la aplicación"

### 5.1 Seguridad de datos (Data Safety)
- **¿La app recopila o comparte datos?** Sí, recopila. **No vende** datos y **no comparte** con terceros para publicidad.
- **¿Los datos están cifrados en tránsito?** Sí (HTTPS/TLS).
- **¿Ofreces una forma de solicitar la eliminación de la cuenta?** Sí → `https://inversionesdanger3000.com/eliminar-cuenta`.

Tabla de tipos de datos a marcar:

| Categoría Play Console | Tipo de dato | ¿Recopilado? | ¿Compartido? | ¿Opcional? | Finalidad |
|---|---|---|---|---|---|
| Información personal | Nombre | Sí | No | Requerido | Funcionalidad de la app, Gestión de cuentas |
| Información personal | Dirección de correo electrónico | Sí | No | Requerido | Funcionalidad de la app, Gestión de cuentas |
| Información personal | IDs de usuario (usuario/cédula) | Sí | No | Requerido | Funcionalidad de la app, Gestión de cuentas, Prevención de fraude |
| Información personal | Número de teléfono | Sí | No | Requerido | Funcionalidad de la app, Gestión de cuentas |
| Información personal | Dirección física (ciudad/estado/dirección) | Sí | No | Opcional (estado requerido para plan) | Funcionalidad de la app |
| Información financiera | Otra información financiera (contratos, cuotas, referencias de pago) | Sí | No | Opcional (solo al contratar/pagar) | Funcionalidad de la app |
| Fotos y videos | Fotos (comprobantes de pago) | Sí | No | Opcional | Funcionalidad de la app |
| IDs de dispositivo u otros IDs | Token push (FCM/Expo) / ID de dispositivo biométrico | Sí | Sí (solo infraestructura Expo/FCM para envío de notificaciones) | Requerido/Opcional | Funcionalidad de la app |

> No marcar **Ubicación precisa/aproximada**, **Audio**, **Contactos**, **SMS** ni **Registros de llamadas** — la app no los recopila.

### 5.2 Funciones financieras
- Seleccionar que la app gestiona **financiamiento comercial / pago a plazos de productos propios** (compra de motocicletas de Inversiones Danger 3000 C.A.).
- Aclarar que **NO ofrece préstamos personales en efectivo**, ni préstamos de día de pago, ni tasa APR variable.
- Tasa: **0% anual**, plazos de **7.5 a 12 meses** (30 a 48 semanas), según lo documentado en `/terminos`.

### 5.3 Acceso a la aplicación (revisores de Google)
Como las secciones de contratos, cuotas y reportes de pago requieren inicio de sesión:
1. Crea una **cuenta de prueba dedicada** en producción (cliente de prueba con un contrato demo y cuotas pendientes, sin datos reales de terceros).
2. En **App content → Acceso a la app**, elige *"Todas o algunas funciones están restringidas"* e ingresa:
   - Usuario / cédula / correo de prueba.
   - Contraseña de prueba.
   - Nota: *"Cuenta demo para revisión de Google Play. Permite probar catálogo, contratos, cuotas, reporte de pago, perfil y eliminación de cuenta."*

### 5.4 Otras declaraciones rápidas
- **Anuncios:** No contiene anuncios.
- **Público objetivo:** **18 años o más** (NO marcar niños).
- **Clasificación de contenido (IARC):** responder el cuestionario indicando que no contiene violencia, juego, lenguaje ofensivo ni contenido adulto (obtendrá calificación Todos / +3 o similar).
- **ID de publicidad:** No usa `AD_ID`.
- **Apps de gobierno / noticias / salud / COVID:** No.

---

## 6. Permisos Android verificados en `mobile/app.json`

- `allowBackup: false` (evita respaldos no cifrados de datos locales).
- Permisos bloqueados (`blockedPermissions`):
  - `android.permission.RECORD_AUDIO` (desactivado en `expo-image-picker` con `microphonePermission: false`).
  - `android.permission.READ_MEDIA_IMAGES` y `android.permission.READ_MEDIA_VIDEO` (la selección de comprobantes en Android usa el **System Photo Picker** nativo sin pedir permiso masivo de galería).
  - `android.permission.SYSTEM_ALERT_WINDOW`.
- `targetSdkVersion` y `compileSdkVersion`: **36** (cumple exigencia vigente de Google Play).
- Permisos legítimos que quedan en el APK/AAB: `INTERNET`, `CAMERA` (solo foto de comprobante), `POST_NOTIFICATIONS`, `USE_BIOMETRIC` / `USE_FINGERPRINT`.

---

## 7. Cómo generar el archivo `.aab` firmado para Google Play

Google Play exige **Android App Bundle (`.aab`)** firmado con tu **Upload Keystore**.

### Opción A: Con EAS Build (más simple, Expo gestiona el keystore)
```bash
cd mobile
npx eas-cli@latest login
npx eas-cli@latest build --platform android --profile production
```
Para subirlo a prueba interna:
```bash
npx eas-cli@latest submit --platform android --profile production
```

### Opción B: Con GitHub Actions (`.github/workflows/build-android-aab.yml`)
1. Genera tu Upload Keystore una sola vez en tu computadora (guárdalo en lugar seguro, **nunca lo subas a Git**):
   ```bash
   keytool -genkeypair -v -storetype PKCS12 -keystore credimoto-upload.jks -alias credimoto-upload -keyalg RSA -keysize 2048 -validity 10000
   ```
2. Convierte el keystore a Base64 (PowerShell):
   ```powershell
   [Convert]::ToBase64String([IO.File]::ReadAllBytes("credimoto-upload.jks")) | Set-Clipboard
   ```
3. Agrega estos 4 **Repository Secrets** en GitHub (*Settings → Secrets and variables → Actions*):
   - `ANDROID_KEYSTORE_BASE64` (el Base64 copiado)
   - `ANDROID_KEYSTORE_PASSWORD`
   - `ANDROID_KEY_ALIAS` (`credimoto-upload`)
   - `ANDROID_KEY_PASSWORD`
4. En GitHub → **Actions** → **Build Android AAB (Google Play)** → **Run workflow**.
5. Descarga el artifact `credimoto-clientes-aab-*.aab` y súbelo en **Google Play Console → Pruebas internas** (luego promueve a Prueba cerrada / Producción).

> Recuerda incrementar `versionCode` (1 → 2 → 3…) en cada nueva subida a Play Console.
