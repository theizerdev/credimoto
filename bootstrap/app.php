<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\ApplyTemplateLayout::class,
            \App\Http\Middleware\RegionalConfiguration::class,
        ]);
        $middleware->alias([
            'track-active-session' => \App\Http\Middleware\TrackActiveSession::class,
            'superadmin' => App\Http\Middleware\RedirectIfSuperAdmin::class,
            'ensure-super-admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'cliente.api' => \App\Http\Middleware\EnsureUserIsCliente::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
