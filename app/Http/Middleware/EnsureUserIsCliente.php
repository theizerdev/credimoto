<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsCliente
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse('sanctum');

        $user = $request->user();

        if (!$user || !$user->status || !$user->cliente_id) {
            return response()->json([
                'message' => 'Esta cuenta no tiene acceso habilitado para la app de clientes.',
            ], 403);
        }

        $cliente = $user->cliente()->withoutGlobalScopes()->first();

        if (!$cliente || !$cliente->activo) {
            return response()->json([
                'message' => 'Esta cuenta no tiene acceso habilitado para la app de clientes.',
            ], 403);
        }

        $request->attributes->set('cliente', $cliente);

        return $next($request);
    }
}
