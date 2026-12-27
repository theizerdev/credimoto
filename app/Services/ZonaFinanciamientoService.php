<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Estado;
use Illuminate\Validation\ValidationException;

class ZonaFinanciamientoService
{
    public const ZONA_CAPITAL = 'capital';
    public const ZONA_INTERIOR = 'interior';

    /**
     * Códigos ISO-3166-2:VE para Distrito Capital (Caracas), Miranda y Vargas (La Guaira).
     */
    public const CAPITAL_CODES = ['VE-A', 'VE-M', 'VE-X'];

    public const CAPITAL_NAMES = ['distrito capital', 'caracas', 'miranda', 'la guaira', 'vargas'];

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

    private function buildMetodoSinInicial(): array
    {
        return [
            'codigo' => 'sin_inicial',
            'nombre' => '0% de Inicial (12 Meses)',
            'descripcion' => 'Financiamiento de 12 meses sin inicial en 24 cuotas quincenales o 12 cuotas mensuales.',
            'requiere_inicial' => false,
            'porcentajes_inicial' => [0],
            'frecuencias_permitidas' => ['quincenal', 'mensual'],
            'plazo_semanas_por_frecuencia' => [
                'quincenal' => 48, // 12 meses = 24 cuotas quincenales
                'mensual' => 48,   // 12 meses = 12 cuotas mensuales
            ],
            'cuotas_efectivo_enteras' => false,
            'metodos_pago_permitidos' => ['pago_movil', 'transferencia'],
            'pago_presencial_oficina' => false,
            'nota_pago' => 'Puedes reportar tus pagos mediante Pago Móvil o Transferencia a tasa BCV.',
        ];
    }

    private function buildMetodoConInicial(): array
    {
        return [
            'codigo' => 'con_inicial',
            'nombre' => 'Con Inicial (40% / 50%)',
            'descripcion' => 'Disponible para Distrito Capital, Vargas (La Guaira) y Miranda. Inicial del 40% o 50% con cuotas en Divisas (Efectivo USD) en la oficina.',
            'requiere_inicial' => true,
            'porcentajes_inicial' => [40, 50],
            'frecuencias_permitidas' => ['quincenal', 'mensual'],
            'plazo_semanas_por_frecuencia' => [
                'quincenal' => 30, // 7.5 meses = 15 cuotas quincenales (+ ajuste si aplica)
                'mensual' => 30,   // 7.5 meses = 8 cuotas mensuales (+ ajuste si aplica)
            ],
            'cuotas_efectivo_enteras' => true,
            'metodos_pago_permitidos' => ['efectivo_usd'],
            'pago_presencial_oficina' => true,
            'nota_pago' => 'Los pagos de este financiamiento con inicial deben realizarse en Divisas (Efectivo USD) directamente en la oficina de la empresa.',
        ];
    }

    public function getPolicyForZona(string $zona): array
    {
        $sinInicial = $this->buildMetodoSinInicial();

        if ($zona === self::ZONA_CAPITAL) {
            $conInicial = $this->buildMetodoConInicial();

            return [
                'zona' => self::ZONA_CAPITAL,
                'plan_codigo' => 'capital_dual',
                'plan_nombre' => 'Financiamiento Disponible',
                'descripcion' => 'Disponible para Distrito Capital, Vargas (La Guaira) y Miranda: elige entre 0% de inicial (12 meses) o Con Inicial (40% / 50%) con pagos en Divisas en la oficina.',
                'permite_con_inicial' => true,
                'metodos_financiamiento' => [$sinInicial, $conInicial],
                'porcentajes_inicial' => [0, 40, 50],
                'frecuencias_permitidas' => ['quincenal', 'mensual'],
                'plazo_semanas_por_frecuencia' => [
                    'quincenal' => 48,
                    'mensual' => 48,
                ],
                'plazos_semanas' => [48, 30],
                'cuotas_efectivo_enteras' => false,
                'metodos_pago_permitidos' => ['pago_movil', 'transferencia', 'efectivo_usd'],
                'pago_presencial_oficina' => false,
                'nota_pago' => 'Si eliges 0% de inicial puedes pagar por Pago Móvil o Transferencia a tasa BCV. Si eliges Con Inicial, los pagos deben ser en Divisas (Efectivo USD) en la oficina de la empresa.',
            ];
        }

        return [
            'zona' => self::ZONA_INTERIOR,
            'plan_codigo' => 'interior_12m',
            'plan_nombre' => 'Plan 12 Meses (0% Inicial)',
            'descripcion' => 'Financiamiento de 12 meses sin inicial en 24 cuotas quincenales o 12 cuotas mensuales.',
            'permite_con_inicial' => false,
            'metodos_financiamiento' => [$sinInicial],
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
            if ($cuotaInicial <= 0.01) {
                return [
                    'cuota_inicial' => 0.0,
                    'plazo_semanas' => 48,
                    'frecuencia_pago' => $frecuenciaPago,
                    'redondear_entero' => false,
                ];
            }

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
                            'Para Distrito Capital, Vargas (La Guaira) y Miranda puedes elegir 0%% de inicial o una inicial del 40%% ($%s) o 50%% ($%s).',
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

            return [
                'cuota_inicial' => $normalizedInicial,
                'plazo_semanas' => 30,
                'frecuencia_pago' => $frecuenciaPago,
                'redondear_entero' => true,
            ];
        }

        // Resto de los estados: solo 0% inicial, 48 semanas (24 quincenales o 12 mensuales)
        if ($cuotaInicial > 0.01) {
            throw ValidationException::withMessages([
                'cuota_inicial' => ['Para tu estado solo está disponible el financiamiento de 12 meses con 0% de inicial.'],
            ]);
        }

        return [
            'cuota_inicial' => 0.0,
            'plazo_semanas' => 48,
            'frecuencia_pago' => $frecuenciaPago,
            'redondear_entero' => false,
        ];
    }

    public function requiresOfficeCashPaymentForContrato(Contrato $contrato, ?Cliente $cliente = null): bool
    {
        if ((float) $contrato->cuota_inicial <= 0.01) {
            return false;
        }

        $cliente = $cliente ?? $contrato->cliente()->withoutGlobalScopes()->with('estado')->first();

        return $this->resolveZonaForCliente($cliente) === self::ZONA_CAPITAL;
    }

    public function isPaymentMethodAllowedForCliente(Cliente $cliente, string $metodoPago): bool
    {
        $policy = $this->getPolicyForCliente($cliente);

        return in_array($metodoPago, $policy['metodos_pago_permitidos'], true);
    }
}
