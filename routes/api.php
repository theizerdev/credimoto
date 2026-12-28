<?php

use App\Http\Controllers\Api\V1\Cliente\AuthController as ClienteAuthController;
use App\Http\Controllers\Api\V1\Cliente\CatalogoController as ClienteCatalogoController;
use App\Http\Controllers\Api\V1\Cliente\ContratoController as ClienteContratoController;
use App\Http\Controllers\Api\V1\Cliente\DashboardController as ClienteDashboardController;
use App\Http\Controllers\Api\V1\Cliente\NotificationController as ClienteNotificationController;
use App\Http\Controllers\Api\V1\Cliente\PagoController as ClientePagoController;
use App\Http\Controllers\WhatsAppController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// API v1 App Móvil Clientes
Route::prefix('v1/cliente')->as('api.v1.cliente.')->group(function () {
    Route::post('/auth/login', [ClienteAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('auth.login');
    Route::post('/auth/register', [ClienteAuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('auth.register');
    Route::post('/auth/biometric/status', [ClienteAuthController::class, 'biometricStatus'])
        ->middleware('throttle:20,1')
        ->name('auth.biometric.status');
    Route::post('/auth/biometric/login', [ClienteAuthController::class, 'biometricLogin'])
        ->middleware('throttle:10,1')
        ->name('auth.biometric.login');

    Route::get('/app-version', [\App\Http\Controllers\AppDistributionController::class, 'apiVersion'])->name('app-version');
    Route::get('/estados', [ClienteAuthController::class, 'estados'])->name('estados.index');
    Route::get('/catalogo', [ClienteCatalogoController::class, 'index'])->name('catalogo.index');
    Route::get('/catalogo/{unidadId}', [ClienteCatalogoController::class, 'show'])->name('catalogo.show');
    Route::post('/catalogo/simular', [ClienteCatalogoController::class, 'simular'])->name('catalogo.simular');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [ClienteAuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/logout-all', [ClienteAuthController::class, 'logoutAll'])->name('auth.logout-all');

        Route::middleware('cliente.api')->group(function () {
            Route::get('/me', [ClienteAuthController::class, 'me'])->name('me');
            Route::delete('/me', [ClienteAuthController::class, 'deleteAccount'])->name('me.delete');
            Route::put('/me', [ClienteAuthController::class, 'updateProfile'])->name('me.update');
            Route::put('/me/password', [ClienteAuthController::class, 'changePassword'])->name('me.password');
            Route::get('/me/sessions', [ClienteAuthController::class, 'sessions'])->name('me.sessions');
            Route::delete('/me/sessions/{tokenId}', [ClienteAuthController::class, 'revokeSession'])->name('me.sessions.revoke');
            Route::get('/me/biometric', [ClienteAuthController::class, 'biometricDeviceStatus'])->name('me.biometric.status');
            Route::post('/me/biometric/enable', [ClienteAuthController::class, 'enableBiometric'])->name('me.biometric.enable');
            Route::delete('/me/biometric', [ClienteAuthController::class, 'disableBiometric'])->name('me.biometric.disable');

            Route::post('/devices/push-token', [ClienteAuthController::class, 'registerPushToken'])->name('devices.push-token.store');
            Route::delete('/devices/push-token', [ClienteAuthController::class, 'removePushToken'])->name('devices.push-token.destroy');

            Route::get('/dashboard', [ClienteDashboardController::class, 'index'])->name('dashboard');
            Route::get('/exchange-rate', [ClienteDashboardController::class, 'exchangeRate'])->name('exchange-rate');

            Route::get('/contracts', [ClienteContratoController::class, 'index'])->name('contracts.index');
            Route::post('/contracts', [ClienteContratoController::class, 'store'])->name('contracts.store');
            Route::get('/contracts/{id}', [ClienteContratoController::class, 'show'])->name('contracts.show');
            Route::get('/timeline', [ClienteContratoController::class, 'timeline'])->name('timeline');

            Route::get('/payments', [ClientePagoController::class, 'index'])->name('payments.index');
            Route::get('/payments/{id}/receipt-pdf', [ClientePagoController::class, 'receiptPdf'])->name('payments.receipt-pdf');
            Route::get('/bank-accounts', [ClientePagoController::class, 'bankAccounts'])->name('bank-accounts.index');
            Route::get('/payment-reports', [ClientePagoController::class, 'reportsIndex'])->name('payment-reports.index');
            Route::post('/payment-reports', [ClientePagoController::class, 'reportsStore'])->name('payment-reports.store');

            Route::get('/notifications', [ClienteNotificationController::class, 'index'])->name('notifications.index');
            Route::post('/notifications/read-all', [ClienteNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
            Route::post('/notifications/{id}/read', [ClienteNotificationController::class, 'markAsRead'])->name('notifications.read');
        });
    });
});



// WhatsApp API Routes
Route::prefix('whatsapp')->group(function () {
    Route::get('/status', [WhatsAppController::class, 'status']);
    Route::get('/qr-code', [WhatsAppController::class, 'qrCode']);
    Route::post('/send-message', [WhatsAppController::class, 'sendMessage']);
    Route::get('/messages', [WhatsAppController::class, 'messages']);
    Route::post('/connect', [WhatsAppController::class, 'connect']);
    Route::post('/disconnect', [WhatsAppController::class, 'disconnect']);
    Route::post('/webhook', [WhatsAppController::class, 'webhook']);
});

// Sorteo API Routes
Route::prefix('sorteo')->group(function () {
    Route::post('/ejecutar', [\App\Http\Controllers\Api\SorteoController::class, 'ejecutar']);
    Route::get('/historial', [\App\Http\Controllers\Api\SorteoController::class, 'historial']);
    Route::get('/verificar/{id}', [\App\Http\Controllers\Api\SorteoController::class, 'verificar']);
    Route::get('/elegibles', [\App\Http\Controllers\Api\SorteoController::class, 'contratosElegibles']);
});