<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Estado;
use Illuminate\Validation\ValidationException;

class ZonaFinanciamientoService
{
    public const ZONA_CAPITAL = 'capital';
    public const ZONA_INTERIOR = 'interior';

    /**
     * Códigos ISO-3166-2:VE para Caracas (Distrito Capital), Miranda y La Guaira.
     */
    public const CAPITAL_CODES = ['VE-A', 'VE-M', 'VE-X'];

    public const CAPITAL_NAMES = ['distrito capital', 'caracas', 'miranda', 'la guaira'];

    public function isEstadoCapital(?Estado $estado, ?string $fallbackRegion = null): bool
    {
        if ($estado) {
            if ($estado->codigo && in_array(strtoupper(trim($estado->codigo)), self::CAPITAL_CODES, true)) {
                return true;
            }
            $normalized = mb_strtolower(trim($estado->nombre));
            if (in_array($normalized, self::CAPITAL_NAMES, true)) {
                return true;
            }
        }

        if ($fallbackRegion !== null && trim($fallbackRegion) !== '') {
            $normalizedFallback = mb_strtolower(trim($fallbackRegion));
            if (in_array($normalizedFallback, self::CAPITAL_NAMES, true)) {
                return true;
            }
        }

        return false;
    }

    public function resolveZonaForCliente(?Cliente $cliente): string
    {
        if (!$cliente) {
            return self::ZONA_INTERIOR;
        }

        $cliente->loadMissing('estado');

        return $this->isEstadoCapital($cliente->estado, $cliente->estado_region)
            ? self::ZONA_CAPITAL
            : self::ZONA_INTERIOR;
    }

    public function resolveZonaByEstadoId(?int $estadoId): string
    {
        if (!$estadoId) {
            return self::ZONA_INTERIOR;
        }

        $estado = Estado::find($estadoId);

        return $this->isEstadoCapital($estado)
            ? self::ZONA_CAPITAL
            : self::ZONA_INTERIOR;
    }

    public function getPolicyForCliente(?Cliente $cliente): array
    {
        return $this->getPolicyForZona($this->resolveZonaForCliente($cliente));
    }

    public function getPolicyForEstadoId(?int $estadoId): array
    {
        return $this->getPolicyForZona($this->resolveZonaByEstadoId($estadoId));
    }

    public function getPolicyForZona(string $zona): array
    {
        if ($zona === self::ZONA_CAPITAL) {
            return [
                'zona' => self::ZONA_CAPITAL,
                'plan_codigo' => 'capital_40_50',
                'plan_nombre' => 'Financiamiento 40% / 50%',
                'descripcion' => 'Disponible para Caracas, Miranda y La Guaira. Inicial del 40% o 50% y cuotas en Efectivo USD sin decimales.',
                'porcentajes_inicial' => [40, 50],
                'frecuencias_permitidas' => ['quincenal', 'mensual'],
                'plazo_semanas_por_frecuencia' => [
                    'quincenal' => 30, // 7.5 meses = 15 cuotas quincenales (+ ajuste si aplica)
                    'mensual' => 30,   // 7.5 meses = 8 cuotas mensuales (+ ajuste si aplica)
                ],
                'plazos_semanas' => [30],
                'cuotas_efectivo_enteras' => true,
                'metodos_pago_permitidos' => ['efectivo_usd'],
                'pago_presencial_oficina' => true,
                'nota_pago' => 'Los pagos de este plan se realizan en Efectivo USD directamente en nuestra oficina.',
            ];
        }

        return [
            'zona' => self::ZONA_INTERIOR,
            'plan_codigo' => 'interior_12m',
            'plan_nombre' => 'Plan 12 Meses (0% Inicial)',
            'descripcion' => 'Financiamiento sin inicial en 24 cuotas quincenales o 12 cuotas mensuales.',
            'porcentajes_inicial' => [0],
            'frecuencias_permitidas' => ['quincenal', 'mensual'],
            'plazo_semanas_por_frecuencia' => [
                'quincenal' => 48, // 12 meses = 24 cuotas quincenales
                'mensual' => 48,   // 12 meses = 12 cuotas mensuales
            ],
            'plazos_semanas' => [48],
            'cuotas_efectivo_enteras' => false,
            'metodos_pago_permitidos' => ['pago_movil', 'transferencia'],
            'pago_presencial_oficina' => false,
            'nota_pago' => 'Puedes reportar tus pagos mediante Pago Móvil o Transferencia a tasa BCV.',
        ];
    }

    /**
     * Valida y normaliza las condiciones de financiamiento para un cliente según su estado.
     *
     * @return array{cuota_inicial: float, plazo_semanas: int, frecuencia_pago: string, redondear_entero: bool}
     */
    public function validateAndNormalizeContractTerms(
        Cliente $cliente,
        float $precioVenta,
        float $cuotaInicial,
        int $plazoSemanas,
        string $frecuenciaPago
    ): array {
        $policy = $this->getPolicyForCliente($cliente);

        if (!in_array($frecuenciaPago, $policy['frecuencias_permitidas'], true)) {
            throw ValidationException::withMessages([
                'frecuencia_pago' => ['Para tu estado solo se permite pago quincenal o mensual.'],
            ]);
        }

        if ($policy['zona'] === self::ZONA_CAPITAL) {
            $inicial40 = round($precioVenta * 0.40, 2);
            $inicial50 = round($precioVenta * 0.50, 2);
            $inicial40Int = (float) round($inicial40);
            $inicial50Int = (float) round($inicial50);

            $isValidInicial =
                abs($cuotaInicial - $inicial40) <= 1.0 ||
                abs($cuotaInicial - $inicial50) <= 1.0 ||
                abs($cuotaInicial - $inicial40Int) <= 1.0 ||
                abs($cuotaInicial - $inicial50Int) <= 1.0;

            if (!$isValidInicial) {
                throw ValidationException::withMessages([
                    'cuota_inicial' => [
                        sprintf(
                            'Para clientes en Caracas, Miranda y La Guaira la inicial debe ser del 40%% ($%s) o 50%% ($%s).',
                            number_format($inicial40Int, 0),
                            number_format($inicial50Int, 0)
                        ),
                    ],
                ]);
            }

            // Normalize to exact integer dollar for cash initial payment
            $dist40 = abs($cuotaInicial - $inicial40Int);
            $dist50 = abs($cuotaInicial - $inicial50Int);
            $normalizedInicial = $dist40 <= $dist50 ? $inicial40Int : $inicial50Int;
            $normalizedPlazo = $policy['plazo_semanas_por_frecuencia'][$frecuenciaPago] ?? 30;

            return [
                'cuota_inicial' => $normalizedInicial,
                'plazo_semanas' => $normalizedPlazo,
                'frecuencia_pago' => $frecuenciaPago,
                'redondear_entero' => true,
            ];
        }

        // Resto de los estados: 0% inicial, 48 semanas (24 quincenales o 12 mensuales)
        if ($cuotaInicial > 0.01) {
            throw ValidationException::withMessages([
                'cuota_inicial' => ['El plan disponible para tu estado es con 0% de inicial.'],
            ]);
        }

        $normalizedPlazo = $policy['plazo_semanas_por_frecuencia'][$frecuenciaPago] ?? 48;

        return [
            'cuota_inicial' => 0.0,
            'plazo_semanas' => $normalizedPlazo,
            'frecuencia_pago' => $frecuenciaPago,
            'redondear_entero' => false,
        ];
    }

    public function isPaymentMethodAllowedForCliente(Cliente $cliente, string $metodoPago): bool
    {
        $policy = $this->getPolicyForCliente($cliente);

        return in_array($metodoPago, $policy['metodos_pago_permitidos'], true);
    }
}
