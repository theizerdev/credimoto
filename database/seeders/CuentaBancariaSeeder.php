<?php

namespace Database\Seeders;

use App\Models\CuentaBancaria;
use App\Models\Empresa;
use Illuminate\Database\Seeder;

class CuentaBancariaSeeder extends Seeder
{
    public function run(): void
    {
        $empresas = Empresa::where('status', true)->get();

        foreach ($empresas as $empresa) {
            $titular = $empresa->razon_social ?: 'Inversiones Danger 3000 C.A.';
            $rif = $empresa->documento ?: 'J-40158380-6';
            $telefono = $empresa->telefono ?: '0412-245-1222';

            $defaults = [
                [
                    'metodo_pago' => CuentaBancaria::METODO_PAGO_MOVIL,
                    'banco' => 'Banesco',
                    'codigo_banco' => '0134',
                    'titular' => $titular,
                    'rif' => $rif,
                    'telefono' => $telefono,
                    'numero_cuenta' => null,
                    'tipo_cuenta' => null,
                    'notas' => 'Confirmación rápida · Cuenta principal Pago Móvil',
                ],
                [
                    'metodo_pago' => CuentaBancaria::METODO_PAGO_MOVIL,
                    'banco' => 'Banco de Venezuela',
                    'codigo_banco' => '0102',
                    'titular' => $titular,
                    'rif' => $rif,
                    'telefono' => $telefono,
                    'numero_cuenta' => null,
                    'tipo_cuenta' => null,
                    'notas' => 'Pago Móvil BDV disponible 24/7',
                ],
                [
                    'metodo_pago' => CuentaBancaria::METODO_TRANSFERENCIA,
                    'banco' => 'Banesco',
                    'codigo_banco' => '0134',
                    'titular' => $titular,
                    'rif' => $rif,
                    'telefono' => null,
                    'numero_cuenta' => '0134-0000-00-0000000000',
                    'tipo_cuenta' => 'Corriente',
                    'notas' => 'Puede demorar más de 48 hrs si es interbancaria',
                ],
                [
                    'metodo_pago' => CuentaBancaria::METODO_TRANSFERENCIA,
                    'banco' => 'Mercantil',
                    'codigo_banco' => '0105',
                    'titular' => $titular,
                    'rif' => $rif,
                    'telefono' => null,
                    'numero_cuenta' => '0105-0000-00-0000000000',
                    'tipo_cuenta' => 'Corriente',
                    'notas' => 'Transferencias mismo banco o interbancarias',
                ],
            ];

            foreach ($defaults as $item) {
                CuentaBancaria::withoutGlobalScopes()->updateOrCreate(
                    [
                        'empresa_id' => $empresa->id,
                        'metodo_pago' => $item['metodo_pago'],
                        'banco' => $item['banco'],
                    ],
                    array_merge($item, [
                        'empresa_id' => $empresa->id,
                        'activo' => true,
                    ])
                );
            }
        }
    }
}
