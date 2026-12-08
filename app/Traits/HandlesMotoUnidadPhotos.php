<?php

namespace App\Traits;

use App\Models\MotoUnidad;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use RuntimeException;
use Throwable;

trait HandlesMotoUnidadPhotos
{
    use WithFileUploads;

    public array $fotos = [];

    protected function reglasFotos(int $max = 10): array
    {
        return [
            'fotos' => ['nullable', 'array', 'max:' . $max],
            'fotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function quitarFotoNueva(int $indice): void
    {
        if (array_key_exists($indice, $this->fotos)) {
            unset($this->fotos[$indice]);
            $this->fotos = array_values($this->fotos);
        }
    }

    protected function guardarUnidadConFotos(callable $guardarUnidad): MotoUnidad
    {
        $rutasGuardadas = [];

        try {
            return DB::transaction(function () use ($guardarUnidad, &$rutasGuardadas): MotoUnidad {
                $unidad = $guardarUnidad();

                foreach ($this->fotos as $foto) {
                    $ruta = $foto->store('moto-unidades', 'public');

                    if (!is_string($ruta) || $ruta === '') {
                        throw new RuntimeException('No se pudo guardar una de las fotos de la unidad.');
                    }

                    $rutasGuardadas[] = $ruta;
                    $unidad->fotos()->create(['ruta' => $ruta]);
                }

                return $unidad;
            });
        } catch (Throwable $exception) {
            if ($rutasGuardadas !== [] && !Storage::disk('public')->delete($rutasGuardadas)) {
                Log::error('No se pudieron limpiar fotos de unidad tras fallar la transacción.', [
                    'rutas' => $rutasGuardadas,
                ]);
            }

            throw $exception;
        }
    }
}
