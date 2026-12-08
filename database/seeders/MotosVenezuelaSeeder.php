<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\MotoUnidadFoto;
use App\Models\Sucursal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MotosVenezuelaSeeder extends Seeder
{
    public function run(): void
    {
        $empresa = Empresa::query()->orderBy('id')->first();

        if (!$empresa) {
            throw new RuntimeException('No hay empresas registradas. Ejecute EmpresaSeeder antes de MotosVenezuelaSeeder.');
        }

        $sucursal = Sucursal::query()
            ->where('empresa_id', $empresa->id)
            ->orderBy('id')
            ->first();

        if (!$sucursal) {
            throw new RuntimeException('No hay sucursales registradas para la empresa. Ejecute SucursalSeeder antes de MotosVenezuelaSeeder.');
        }

        $motos = [
            ['marca' => 'Bera', 'modelo' => 'BR-150', 'cilindrada' => '150cc', 'tipo' => 'Trabajo', 'color_principal' => 'Rojo', 'precio_venta_base' => 1350],
            ['marca' => 'Bera', 'modelo' => 'SBR 150', 'cilindrada' => '150cc', 'tipo' => 'Paseo', 'color_principal' => 'Negro', 'precio_venta_base' => 1500],
            ['marca' => 'Empire Keeway', 'modelo' => 'Horse 150', 'cilindrada' => '150cc', 'tipo' => 'Trabajo', 'color_principal' => 'Azul', 'precio_venta_base' => 1450],
            ['marca' => 'Empire Keeway', 'modelo' => 'Owen 150', 'cilindrada' => '150cc', 'tipo' => 'Paseo', 'color_principal' => 'Negro', 'precio_venta_base' => 1550],
            ['marca' => 'Empire Keeway', 'modelo' => 'Arsen II 150', 'cilindrada' => '150cc', 'tipo' => 'Deportiva', 'color_principal' => 'Rojo', 'precio_venta_base' => 1750],
            ['marca' => 'Haojue', 'modelo' => 'NK 150', 'cilindrada' => '150cc', 'tipo' => 'Trabajo', 'color_principal' => 'Negro', 'precio_venta_base' => 1850],
            ['marca' => 'Honda', 'modelo' => 'XR 150L', 'cilindrada' => '150cc', 'tipo' => 'Trabajo', 'color_principal' => 'Rojo', 'precio_venta_base' => 3200],
            ['marca' => 'Suzuki', 'modelo' => 'GN 125', 'cilindrada' => '125cc', 'tipo' => 'Paseo', 'color_principal' => 'Negro', 'precio_venta_base' => 2100],
            ['marca' => 'Yamaha', 'modelo' => 'XTZ 150', 'cilindrada' => '150cc', 'tipo' => 'Trabajo', 'color_principal' => 'Azul', 'precio_venta_base' => 2950],
        ];
        $unidadesPorMoto = 3;
        $imagenesEncontradas = 0;
        $rutasCopiadas = [];

        try {
            DB::transaction(function () use ($motos, $empresa, $sucursal, $unidadesPorMoto, &$imagenesEncontradas, &$rutasCopiadas): void {
                foreach ($motos as $motoIndex => $datos) {
                    $identidad = [
                        'marca' => $datos['marca'],
                        'modelo' => $datos['modelo'],
                        'anio' => 2025,
                        'empresa_id' => $empresa->id,
                    ];
                    $imagenModelo = $this->buscarImagenModelo($datos['marca'], $datos['modelo']);
                    $atributosMoto = array_merge($datos, [
                        'anio' => 2025,
                        'descripcion' => 'Registro de prueba para catálogo de motos comercializadas en Venezuela. Precio referencial en USD.',
                        'costo_referencial' => round($datos['precio_venta_base'] * 0.8, 2),
                        'activo' => true,
                    ]);

                    if ($imagenModelo) {
                        $atributosMoto['imagen_url'] = Storage::disk('public')->url($imagenModelo);
                        $imagenesEncontradas++;
                    }

                    $moto = Moto::withTrashed()->updateOrCreate($identidad, $atributosMoto);

                    if ($moto->trashed()) {
                        $moto->restore();
                    }

                    for ($unidadIndex = 1; $unidadIndex <= $unidadesPorMoto; $unidadIndex++) {
                        $vin = sprintf('VZCRDMAA%03d%02d2026', $motoIndex + 1, $unidadIndex);
                        $unidad = MotoUnidad::withoutGlobalScopes()
                            ->withTrashed()
                            ->updateOrCreate(
                                ['vin' => $vin],
                                [
                                    'moto_id' => $moto->id,
                                    'numero_motor' => sprintf('MOTVZ%03d%02d', $motoIndex + 1, $unidadIndex),
                                    'numero_chasis' => sprintf('CHSVZ%03d%02d', $motoIndex + 1, $unidadIndex),
                                    'placa' => null,
                                    'color_especifico' => $datos['color_principal'],
                                    'kilometraje' => 0,
                                    'costo_compra' => round($datos['precio_venta_base'] * 0.8, 2),
                                    'precio_venta' => $datos['precio_venta_base'],
                                    'estado' => 'disponible',
                                    'condicion' => 'nuevo',
                                    'fecha_ingreso' => now()->toDateString(),
                                    'fecha_venta' => null,
                                    'empresa_id' => $empresa->id,
                                    'sucursal_id' => $sucursal->id,
                                    'notas' => 'Unidad disponible de prueba.',
                                ]
                            );

                        if ($unidad->trashed()) {
                            $unidad->restore();
                        }

                        if ($imagenModelo) {
                            $extension = pathinfo($imagenModelo, PATHINFO_EXTENSION);
                            $rutaUnidad = 'moto-unidades/demo/' . $vin . '-referencia.' . $extension;

                            if (!Storage::disk('public')->exists($rutaUnidad)) {
                                if (!Storage::disk('public')->copy($imagenModelo, $rutaUnidad)) {
                                    throw new RuntimeException('No se pudo copiar la foto referencial de ' . $moto->titulo . '.');
                                }

                                $rutasCopiadas[] = $rutaUnidad;
                            }

                            MotoUnidadFoto::updateOrCreate(
                                ['moto_unidad_id' => $unidad->id, 'ruta' => $rutaUnidad],
                                [
                                    'descripcion' => 'Imagen referencial del modelo; no es una foto real de esta unidad.',
                                    'orden' => 0,
                                ]
                            );
                        }
                    }
                }
            });
        } catch (Throwable $exception) {
            if ($rutasCopiadas !== [] && !Storage::disk('public')->delete($rutasCopiadas)) {
                Log::error('No se pudieron limpiar fotos copiadas por MotosVenezuelaSeeder.', [
                    'rutas' => $rutasCopiadas,
                ]);
            }

            throw $exception;
        }

        $this->command?->info(count($motos) . ' modelos y ' . (count($motos) * $unidadesPorMoto) . ' unidades disponibles cargados o actualizados.');

        if ($imagenesEncontradas > 0) {
            $this->command?->info($imagenesEncontradas . ' fotos de modelo autorizadas asociadas.');
        } else {
            $this->command?->warn('No hay fotos de modelo. Coloque imágenes con permiso en storage/app/public/motos-marcas/{marca-modelo}.{jpg|jpeg|png|webp}.');
        }
    }

    private function buscarImagenModelo(string $marca, string $modelo): ?string
    {
        $nombreBase = 'motos-marcas/' . Str::slug($marca . '-' . $modelo);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
            $ruta = $nombreBase . '.' . $extension;

            if (Storage::disk('public')->exists($ruta)) {
                return $ruta;
            }
        }

        return null;
    }
}
