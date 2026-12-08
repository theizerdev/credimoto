<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Moto;
use App\Models\MotoUnidad;
use App\Models\MotoUnidadFoto;
use App\Models\Sucursal;
use Database\Seeders\MotosVenezuelaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MotosVenezuelaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_three_available_units_for_each_motorcycle_without_duplicates(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('motos-marcas/bera-br-150.jpg', 'foto con licencia');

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
        $this->assertCount(3, MotoUnidadFoto::all());

        foreach ($motos as $moto) {
            $this->assertSame(3, $unidades->where('moto_id', $moto->id)->count());
        }

        $motoConImagen = $motos->firstWhere('modelo', 'BR-150');
        $this->assertSame(Storage::disk('public')->url('motos-marcas/bera-br-150.jpg'), $motoConImagen->imagen_url);

        foreach (MotoUnidadFoto::all() as $foto) {
            Storage::disk('public')->assertExists($foto->ruta);
        }
    }
}
