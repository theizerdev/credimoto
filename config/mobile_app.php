<?php

return [
    'name' => env('MOBILE_APP_NAME', 'CrediMoto Clientes'),
    'package' => env('MOBILE_APP_PACKAGE', 'com.credimoto.clientes'),
    'latest_version' => env('MOBILE_APP_LATEST_VERSION', '1.0.0'),
    'latest_version_code' => (int) env('MOBILE_APP_LATEST_VERSION_CODE', 1),
    'min_supported_version_code' => (int) env('MOBILE_APP_MIN_VERSION_CODE', 1),
    'release_notes' => env(
        'MOBILE_APP_RELEASE_NOTES',
        'Catálogo de motocicletas, simulador de financiamiento por estado, consulta de cuotas, recibos PDF, reporte de pagos, modo claro/oscuro, color personalizable y acceso biométrico.'
    ),
    'apk_filename' => env('MOBILE_APP_APK_FILENAME', 'credimoto-clientes.apk'),
    'apk_directory' => env('MOBILE_APP_APK_DIRECTORY', public_path('downloads')),
    'external_download_url' => env('MOBILE_APP_EXTERNAL_DOWNLOAD_URL'),
    'metadata_path' => env('MOBILE_APP_METADATA_PATH', storage_path('app/mobile_app/release.json')),
];
