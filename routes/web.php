<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Dashboard;
use App\Livewire\Auth\TwoFactorLogin;
use App\Livewire\SuperAdmin\Dashboard as SuperAdminDashboard;
use Illuminate\Support\Facades\Http;


Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['es', 'en'])) {
        Session::put('locale', $locale);
    }
    return redirect()->back();
})->name('lang.switch');

// La ruta raíz siempre redirige a la administración (el middleware auth lleva a /login si no hay sesión)
Route::get('/', function () {
    return redirect()->route('admin.dashboard');
})->name('home');

// Redirección inteligente al panel según rol del usuario autenticado
Route::get('/panel', function () {
    $user = \Auth::user();
    if ($user->cliente_id) {
        return redirect()->to('/cliente/app');
    }
    if ($user->id == 1 || $user->hasRole('Super Administrador')) {
        return redirect()->to('superadmin/dashboard');
    }
    return redirect()->to('admin/dashboard');
})->middleware('auth')->name('panel.redirect');

// Rutas de autenticación con Livewire (sin registro público web)
Route::middleware('guest')->group(function () {
    Route::get('login', \App\Livewire\Auth\Login::class)->name('login');
    Route::get('password/reset', \App\Livewire\Auth\ForgotPassword::class)->name('password.request');
    Route::get('password/reset/{token}', \App\Livewire\Auth\ResetPassword::class)->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', \App\Livewire\Auth\VerifyCode::class)->name('verification.notice');
    Route::get('verify-email/{id}/{hash}', function (string $id, string $hash) {
        // Esta ruta se usa para la verificación real del correo electrónico
        // Pero como estamos usando Livewire, simplemente redirigimos al componente Verify
        return redirect()->route('verification.notice');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
});

// Ruta de logout
Route::post('logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/');
})->name('logout');




// Ruta para verificación 2FA
Route::get('/two-factor-login', \App\Livewire\Auth\TwoFactorLogin::class)->name('two-factor.login');

// Super Admin routes
Route::group(['prefix' => 'superadmin', 'as' => 'superadmin.', 'middleware' => ['auth', 'verified']], function () {
    Route::get('/dashboard', SuperAdminDashboard::class)->name('dashboard');
});

// Admin routes
Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
   Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('/dashboard', \App\Livewire\Admin\Dashboard\Index::class)->name('dashboard');
        require __DIR__.'/admin.php';
        require __DIR__.'/api_whatsapp_react.php';
   });
});

Route::get('/admin/template-customization', \App\Livewire\Admin\TemplateCustomization\Index::class)
    ->middleware(['auth'])
    ->name('admin.template-customization');

// App Cliente (SPA React) — catch-all para que React Router maneje las sub-rutas
Route::middleware(['auth', 'verified'])
    ->get('/cliente/app/{any?}', function () {
        return view('cliente.app');
    })
    ->where('any', '.*')
    ->name('cliente.app');

// API Cliente (session-based, mismas credenciales web)
Route::prefix('cliente/api')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/contracts', [\App\Http\Controllers\Cliente\Api\MobileController::class, 'contracts']);
    Route::get('/contracts/{id}', [\App\Http\Controllers\Cliente\Api\MobileController::class, 'contractShow']);
    Route::get('/timeline', [\App\Http\Controllers\Cliente\Api\MobileController::class, 'timeline']);
    Route::get('/me', [\App\Http\Controllers\Cliente\Api\MobileController::class, 'me']);
    Route::put('/me', [\App\Http\Controllers\Cliente\Api\MobileController::class, 'updateProfile']);
    Route::put('/me/password', [\App\Http\Controllers\Cliente\Api\MobileController::class, 'changePassword']);
    Route::get('/me/sessions', [\App\Http\Controllers\Cliente\Api\MobileController::class, 'sessions']);
    Route::post('/me/logout', [\App\Http\Controllers\Cliente\Api\MobileController::class, 'logout']);
});

// Test WhatsApp API
Route::get('/test-whatsapp', function () {
    try {
        $health = Http::timeout(5)->get('http://localhost:3001/health');
        $status = Http::withHeaders(['X-API-Key' => 'test-api-key-vargas-centro'])->timeout(10)->get('http://localhost:3001/api/whatsapp/status');
        
        return response()->json([
            'health' => ['success' => $health->successful(), 'status' => $health->status(), 'body' => $health->json()],
            'status' => ['success' => $status->successful(), 'status' => $status->status(), 'body' => $status->json()]
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()]);
    }
});

// Test send message
Route::get('/test-send-message', function () {
    try {
        $response = Http::withHeaders([
            'X-API-Key' => 'test-api-key-vargas-centro',
            'Content-Type' => 'application/json'
        ])->timeout(30)->post('http://localhost:3001/api/whatsapp/send', [
            'to' => '584121234567',
            'message' => 'Mensaje de prueba desde Laravel',
            'type' => 'text'
        ]);
        
        return response()->json([
            'success' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json()
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()]);
    }
});

// Sorteo Interactivo (standalone SPA)
Route::get('/sorteo', function () {
    return view('sorteo.app');
})->name('sorteo.app');

// Descarga oficial de la app Android (APK directo + código QR)
Route::get('/app', [\App\Http\Controllers\AppDistributionController::class, 'downloadPage'])->name('app.download.page');
Route::get('/descargar', fn () => redirect()->route('app.download.page', [], 301));
Route::get('/app/descargar-apk', [\App\Http\Controllers\AppDistributionController::class, 'downloadApk'])->name('app.download.apk');
Route::get('/app/qr.svg', [\App\Http\Controllers\AppDistributionController::class, 'qrSvg'])->name('app.download.qr');

// Páginas públicas legales y de soporte (Google Play Console)
Route::get('/privacidad', [\App\Http\Controllers\LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/politica-de-privacidad', fn () => redirect()->route('legal.privacy', [], 301));
Route::get('/terminos', [\App\Http\Controllers\LegalController::class, 'terms'])->name('legal.terms');
Route::get('/terminos-y-condiciones', fn () => redirect()->route('legal.terms', [], 301));
Route::get('/eliminar-cuenta', [\App\Http\Controllers\LegalController::class, 'deleteAccountForm'])->name('legal.delete-account');
Route::post('/eliminar-cuenta', [\App\Http\Controllers\LegalController::class, 'deleteAccountSubmit'])
    ->middleware('throttle:5,1')
    ->name('legal.delete-account.submit');
Route::get('/soporte', [\App\Http\Controllers\LegalController::class, 'support'])->name('legal.support');

// Ruta de prueba para configuración regional
Route::get('/test/regional-configuration', \App\Livewire\TestRegionalConfiguration::class)
    ->middleware(['auth'])
    ->name('test.regional-configuration');
