<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\Sucursal;
use Database\Seeders\MotosVenezuelaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotosVenezuelaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_three_available_units_for_each_motorcycle_without_duplicates(): void
    {
        $empresa = Empresa::create([
            'razon_social' => 'Empresa de prueba',
            'documento' => 'J123456789',
        ]);

        Sucursal::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Sucursal de prueba',
        ]);

        $this->seed(MotosVenezuelaSeeder::class);
        $this->seed(MotosVenezuelaSeeder::class);

        $motos = Moto::where('empresa_id', $empresa->id)->get();
        $unidades = MotoUnidad::where('empresa_id', $empresa->id)
            ->where('estado', 'disponible')
            ->get();

        $this->assertCount(9, $motos);
        $this->assertCount(27, $unidades);

        foreach ($motos as $moto) {
            $this->assertSame(3, $unidades->where('moto_id', $moto->id)->count());
        }
    }
}
