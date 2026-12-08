<?php

namespace Database\Seeders;

use App\Models\Estado;
use App\Models\Pais;
use Illuminate\Database\Seeder;

class EstadoVenezuelaSeeder extends Seeder
{
    public function run(): void
    {
        $paisId = Pais::where('codigo_iso2', 'VE')
            ->orWhere('nombre', 'like', '%Venezuela%')
            ->value('id');

        foreach (Estado::venezuelaDefaults() as $item) {
            Estado::updateOrCreate(
                ['codigo' => $item['codigo']],
                [
                    'pais_id' => $paisId,
                    'nombre' => $item['nombre'],
                    'capital' => $item['capital'],
                    'activo' => true,
                ]
            );
        }
    }
}
