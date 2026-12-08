<?php

namespace App\Http\Controllers\Api\V1\Cliente;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\ExchangeRate;
use Illuminate\Http\Request;

abstract class BaseClienteController extends Controller
{
    protected function resolveCliente(Request $request): Cliente
    {
        $cliente = $request->attributes->get('cliente');

        if ($cliente instanceof Cliente) {
            return $cliente;
        }

        return $request->user()->cliente()->withoutGlobalScopes()->firstOrFail();
    }

    protected function latestExchangeRate(): ?ExchangeRate
    {
        return ExchangeRate::query()
            ->orderByDesc('date')
            ->orderByDesc('fetch_time')
            ->orderByDesc('id')
            ->first();
    }

    protected function toBolivares(?float $usdAmount, ?ExchangeRate $rate): ?float
    {
        if ($usdAmount === null || !$rate || !$rate->usd_rate) {
            return null;
        }

        return round($usdAmount * (float) $rate->usd_rate, 2);
    }

    protected function perPage(Request $request, int $default = 15): int
    {
        $perPage = (int) $request->query('per_page', $default);

        return max(1, min(50, $perPage));
    }
}
