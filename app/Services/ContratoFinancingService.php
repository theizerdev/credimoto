<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\InventoryMovement;
use App\Models\MotoUnidad;
use App\Models\Notification;
use App\Models\PlanPago;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContratoFinancingService
{
    public function simular(
        float $precioVenta,
        float $cuotaInicial,
        int $plazoSemanas,
        string $frecuenciaPago,
        float $tasaInteresAnual = 0.0,
        ?string $fechaInicio = null,
        int $diaPagoMensual = 5,
        ?float $tasaBcv = null,
        bool $redondearEntero = false
    ): array {
        if ($precioVenta <= 0) {
            throw ValidationException::withMessages([
                'precio_venta' => ['El precio de la motocicleta debe ser mayor a 0.'],
            ]);
        }

        if ($cuotaInicial < 0 || $cuotaInicial >= $precioVenta) {
            throw ValidationException::withMessages([
                'cuota_inicial' => ['La cuota inicial debe ser mayor o igual a 0 y menor al precio total.'],
            ]);
        }

        if ($plazoSemanas < 1 || $plazoSemanas > 240) {
            throw ValidationException::withMessages([
                'plazo_semanas' => ['El plazo en semanas debe estar entre 1 y 240.'],
            ]);
        }

        if (!in_array($frecuenciaPago, ['semanal', 'quincenal', 'mensual'], true)) {
            throw ValidationException::withMessages([
                'frecuencia_pago' => ['La frecuencia de pago debe ser semanal, quincenal o mensual.'],
            ]);
        }

        $diaPagoMensual = max(1, min(31, $diaPagoMensual));
        $fechaInicioCarbon = $fechaInicio ? Carbon::parse($fechaInicio)->startOfDay() : Carbon::today();
        $fechaInicioStr = $fechaInicioCarbon->toDateString();

        $montoFinanciado = round(max(0, $precioVenta - $cuotaInicial), 2);
        $numCuotas = $this->getNumCuotas($plazoSemanas, $frecuenciaPago);
        $periodsPerYear = $this->getPeriodsPerYear($frecuenciaPago);
        $plazoMeses = max(1, (int) round($plazoSemanas / 4));

        $fechaPago = $fechaInicioCarbon->copy();
        if ($frecuenciaPago === 'semanal') {
            if ($cuotaInicial > 0) {
                $fechaPago->addDays(7);
            }
        } elseif ($frecuenciaPago === 'quincenal') {
            if ($cuotaInicial > 0) {
                $fechaPago->addDays(15);
            }
        } else {
            if ($cuotaInicial > 0 || $fechaInicioCarbon->day > $diaPagoMensual) {
                $fechaPago->addMonth();
            }
            $this->applyMonthlyDay($fechaPago, $diaPagoMensual);
        }

        $fechaPago = $this->getNextBusinessDay($fechaPago);

        $capitalPorCuota = $numCuotas > 0 ? ($montoFinanciado / $numCuotas) : 0.0;
        $interesPorCuota = ($montoFinanciado * ($tasaInteresAnual / 100)) / $periodsPerYear;
        $cuotaExacta = $numCuotas > 0 ? ($capitalPorCuota + $interesPorCuota) : 0.0;
        $cuotaEstimada = $redondearEntero ? (float) floor($cuotaExacta) : round($cuotaExacta, 2);

        $plan = [];
        $saldo = $montoFinanciado;

        if ($cuotaInicial > 0) {
            $plan[] = [
                'numero' => 0,
                'tipo' => 'inicial',
                'fecha' => $fechaInicioStr,
                'monto_capital' => round($cuotaInicial, 2),
                'monto_interes' => 0.0,
                'total' => round($cuotaInicial, 2),
                'total_bs' => $this->toBs($cuotaInicial, $tasaBcv),
                'saldo' => $montoFinanciado,
            ];
        }

        $tipoCuota = match ($frecuenciaPago) {
            'semanal' => 'semanal',
            'quincenal' => 'quincenal',
            default => 'mensual',
        };

        $fechaFinEstimada = $fechaInicioStr;
        $totalAPagar = round($cuotaInicial, 2);
        $cuotaAjusteUsd = 0.0;
        $cuotasRegulares = $numCuotas;

        if ($redondearEntero && $numCuotas > 0 && $montoFinanciado > 0) {
            $totalFinanciadoConInteres = round($cuotaExacta * $numCuotas, 2);
            $cuotaEntera = (float) floor($totalFinanciadoConInteres / $numCuotas);
            if ($cuotaEntera < 1) {
                $cuotaEntera = 1.0;
            }
            $cuotaEstimada = $cuotaEntera;
            $acumulado = $cuotaEntera * $numCuotas;
            $remanente = round($totalFinanciadoConInteres - $acumulado, 2);
            $cuotaAjusteUsd = $remanente >= 0.01 ? (float) ceil($remanente) : 0.0;

            for ($i = 1; $i <= $numCuotas; $i++) {
                $saldo = max(0, round($saldo - $cuotaEntera, 2));
                $fechaCuotaStr = $fechaPago->format('Y-m-d');
                $fechaFinEstimada = $fechaCuotaStr;
                $totalAPagar += $cuotaEntera;

                $plan[] = [
                    'numero' => $i,
                    'tipo' => $tipoCuota,
                    'fecha' => $fechaCuotaStr,
                    'monto_capital' => $cuotaEntera,
                    'monto_interes' => 0.0,
                    'total' => $cuotaEntera,
                    'total_bs' => $this->toBs($cuotaEntera, $tasaBcv),
                    'saldo' => $saldo,
                ];

                $this->advancePaymentDate($fechaPago, $frecuenciaPago, $diaPagoMensual);
            }

            if ($cuotaAjusteUsd > 0) {
                $numCuotas++;
                $fechaCuotaStr = $fechaPago->format('Y-m-d');
                $fechaFinEstimada = $fechaCuotaStr;
                $totalAPagar += $cuotaAjusteUsd;

                $plan[] = [
                    'numero' => $numCuotas,
                    'tipo' => 'ajuste',
                    'fecha' => $fechaCuotaStr,
                    'monto_capital' => $cuotaAjusteUsd,
                    'monto_interes' => 0.0,
                    'total' => $cuotaAjusteUsd,
                    'total_bs' => $this->toBs($cuotaAjusteUsd, $tasaBcv),
                    'saldo' => 0.0,
                ];
            }
        } else {
            for ($i = 1; $i <= $numCuotas; $i++) {
                $totalCuota = round($capitalPorCuota + $interesPorCuota, 2);
                $saldo -= $capitalPorCuota;
                $fechaCuotaStr = $fechaPago->format('Y-m-d');
                $fechaFinEstimada = $fechaCuotaStr;
                $totalAPagar += $totalCuota;

                $plan[] = [
                    'numero' => $i,
                    'tipo' => $tipoCuota,
                    'fecha' => $fechaCuotaStr,
                    'monto_capital' => round($capitalPorCuota, 2),
                    'monto_interes' => round($interesPorCuota, 2),
                    'total' => $totalCuota,
                    'total_bs' => $this->toBs($totalCuota, $tasaBcv),
                    'saldo' => max(0, round($saldo, 2)),
                ];

                $this->advancePaymentDate($fechaPago, $frecuenciaPago, $diaPagoMensual);
            }
        }

        return [
            'precio_venta_final' => round($precioVenta, 2),
            'cuota_inicial' => round($cuotaInicial, 2),
            'monto_financiado' => $montoFinanciado,
            'tasa_interes_anual' => round($tasaInteresAnual, 2),
            'plazo_semanas' => $plazoSemanas,
            'plazo_meses' => $plazoMeses,
            'frecuencia_pago' => $frecuenciaPago,
            'dia_pago_mensual' => $diaPagoMensual,
            'num_cuotas' => $numCuotas,
            'cuotas_regulares' => $cuotasRegulares,
            'cuota_ajuste_usd' => $cuotaAjusteUsd,
            'redondeado_entero' => $redondearEntero,
            'cuota_estimada_usd' => $cuotaEstimada,
            'cuota_estimada_bs' => $this->toBs($cuotaEstimada, $tasaBcv),
            'total_a_pagar_usd' => round($totalAPagar, 2),
            'fecha_inicio' => $fechaInicioStr,
            'fecha_fin_estimada' => $fechaFinEstimada,
            'plan_proyectado' => $plan,
        ];
    }

    public function crearContratoDesdeApp(
        Cliente $cliente,
        int $motoUnidadId,
        array $condiciones,
        ?User $actor = null,
        ?float $tasaBcv = null
    ): Contrato {
        return DB::transaction(function () use ($cliente, $motoUnidadId, $condiciones, $actor, $tasaBcv): Contrato {
            $unidad = MotoUnidad::withoutGlobalScope('multitenancy')
                ->lockForUpdate()
                ->with(['moto', 'sucursal'])
                ->find($motoUnidadId);

            if (!$unidad || $unidad->estado !== 'disponible' || !$unidad->moto || !$unidad->moto->activo) {
                throw ValidationException::withMessages([
                    'moto_unidad_id' => ['Esta motocicleta ya no está disponible para contratación.'],
                ]);
            }

            $precioVenta = (float) $unidad->precio_venta;
            $cuotaInicial = round((float) ($condiciones['cuota_inicial'] ?? 0), 2);
            $plazoSemanas = (int) ($condiciones['plazo_semanas'] ?? 48);
            $frecuenciaPago = (string) ($condiciones['frecuencia_pago'] ?? 'semanal');
            $diaPagoMensual = (int) ($condiciones['dia_pago_mensual'] ?? 5);
            $fechaInicio = $condiciones['fecha_inicio'] ?? now()->toDateString();
            $redondearEntero = (bool) ($condiciones['redondear_entero'] ?? false);

            $simulacion = $this->simular(
                $precioVenta,
                $cuotaInicial,
                $plazoSemanas,
                $frecuenciaPago,
                0.0,
                $fechaInicio,
                $diaPagoMensual,
                $tasaBcv,
                $redondearEntero
            );

            $numeroContrato = $this->generateUniqueContractNumber();

            $contrato = Contrato::create([
                'numero_contrato' => $numeroContrato,
                'empresa_id' => $unidad->empresa_id,
                'sucursal_id' => $unidad->sucursal_id,
                'cliente_id' => $cliente->id,
                'moto_unidad_id' => $unidad->id,
                'vendedor_id' => null,
                'fecha_inicio' => $simulacion['fecha_inicio'],
                'fecha_fin_estimada' => $simulacion['fecha_fin_estimada'],
                'precio_venta_final' => $simulacion['precio_venta_final'],
                'cuota_inicial' => $simulacion['cuota_inicial'],
                'monto_financiado' => $simulacion['monto_financiado'],
                'tasa_interes_anual' => $simulacion['tasa_interes_anual'],
                'plazo_semanas' => $simulacion['plazo_semanas'],
                'plazo_meses' => $simulacion['plazo_meses'],
                'dia_pago_mensual' => $simulacion['dia_pago_mensual'],
                'frecuencia_pago' => $simulacion['frecuencia_pago'],
                'estado' => 'borrador',
                'saldo_pendiente' => $simulacion['monto_financiado'],
                'cuotas_totales' => $simulacion['num_cuotas'],
                'cuotas_pagadas' => 0,
                'cuotas_vencidas' => 0,
                'observaciones' => $condiciones['observaciones'] ?? 'Solicitado desde App Móvil Clientes',
            ]);

            foreach ($simulacion['plan_proyectado'] as $cuota) {
                PlanPago::create([
                    'contrato_id' => $contrato->id,
                    'empresa_id' => $unidad->empresa_id,
                    'sucursal_id' => $unidad->sucursal_id,
                    'numero_cuota' => $cuota['numero'],
                    'tipo_cuota' => $cuota['tipo'],
                    'fecha_vencimiento' => $cuota['fecha'],
                    'monto_capital' => $cuota['monto_capital'],
                    'monto_interes' => $cuota['monto_interes'],
                    'monto_total' => $cuota['total'],
                    'saldo_pendiente' => $cuota['total'],
                    'estado' => 'pendiente',
                ]);
            }

            $unidad->estado = 'reservado';
            $unidad->save();

            InventoryMovement::create([
                'moto_unidad_id' => $unidad->id,
                'tipo' => 'salida',
                'origen_sucursal_id' => $unidad->sucursal_id,
                'destino_sucursal_id' => null,
                'responsable_id' => $actor?->id,
                'cantidad' => 1,
                'observaciones' => "Reserva desde App Clientes - Contrato {$numeroContrato}",
                'occurred_at' => now(),
            ]);

            if ($actor) {
                Notification::create([
                    'user_id' => $actor->id,
                    'type' => 'info',
                    'title' => 'Contrato registrado',
                    'message' => "Tu contrato {$numeroContrato} fue registrado y la moto {$unidad->moto->titulo} quedó reservada.",
                    'data' => [
                        'contrato_id' => $contrato->id,
                        'moto_unidad_id' => $unidad->id,
                    ],
                ]);
            }

            return $contrato->fresh([
                'unidad' => fn ($q) => $q->withoutGlobalScopes()->with(['moto', 'fotos']),
                'sucursal',
                'planPagos' => fn ($q) => $q->withoutGlobalScopes()->orderBy('numero_cuota'),
            ]);
        });
    }

    private function getNumCuotas(int $semanas, string $frecuencia): int
    {
        return match ($frecuencia) {
            'semanal' => $semanas,
            'quincenal' => (int) ceil($semanas / 2),
            default => (int) ceil($semanas / 4),
        };
    }

    private function getPeriodsPerYear(string $frecuencia): int
    {
        return match ($frecuencia) {
            'semanal' => 52,
            'quincenal' => 24,
            default => 12,
        };
    }

    private function getNextBusinessDay(Carbon $fecha): Carbon
    {
        if ($fecha->dayOfWeek === 0) {
            return $fecha->copy()->addDay();
        }

        return $fecha->copy();
    }

    private function advancePaymentDate(Carbon $fechaPago, string $frecuenciaPago, int $diaPagoMensual): void
    {
        if ($frecuenciaPago === 'semanal') {
            $fechaPago->addDays(7);
            if ($fechaPago->dayOfWeek === 0) {
                $fechaPago->addDay();
            }
        } elseif ($frecuenciaPago === 'quincenal') {
            $fechaPago->addDays(15);
            if ($fechaPago->dayOfWeek === 0) {
                $fechaPago->addDay();
            }
        } else {
            $fechaPago->addMonth();
            $this->applyMonthlyDay($fechaPago, $diaPagoMensual);
        }
    }

    private function applyMonthlyDay(Carbon $fecha, int $dia): void
    {
        $fecha->day = min($dia, $fecha->daysInMonth);
    }

    private function toBs(float $usd, ?float $tasaBcv): ?float
    {
        if (!$tasaBcv || $tasaBcv <= 0) {
            return null;
        }

        return round($usd * $tasaBcv, 2);
    }

    private function generateUniqueContractNumber(): string
    {
        do {
            $numeroContrato = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $existe = Contrato::withoutGlobalScopes()->where('numero_contrato', $numeroContrato)->exists();
        } while ($existe);

        return $numeroContrato;
    }
}
