<?php

use App\Models\Estado;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('estados')) {
            Schema::create('estados', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pais_id')->nullable()->constrained('pais')->nullOnDelete();
                $table->string('codigo', 10)->unique();
                $table->string('nombre', 100)->unique();
                $table->string('capital', 100)->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        $paisId = null;
        if (Schema::hasTable('pais')) {
            $paisId = DB::table('pais')
                ->where('codigo_iso2', 'VE')
                ->orWhere('nombre', 'like', '%Venezuela%')
                ->value('id');
        }

        $now = now();
        foreach (Estado::venezuelaDefaults() as $item) {
            DB::table('estados')->updateOrInsert(
                ['codigo' => $item['codigo']],
                [
                    'pais_id' => $paisId,
                    'nombre' => $item['nombre'],
                    'capital' => $item['capital'],
                    'activo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        if (Schema::hasTable('clientes') && !Schema::hasColumn('clientes', 'estado_id')) {
            Schema::table('clientes', function (Blueprint $table) {
                $table->foreignId('estado_id')
                    ->nullable()
                    ->after('ciudad')
                    ->constrained('estados')
                    ->nullOnDelete();
            });
        }

        // Backfill estado_id for existing clients whose estado_region matches a Venezuelan state name
        if (Schema::hasTable('clientes') && Schema::hasColumn('clientes', 'estado_id') && Schema::hasColumn('clientes', 'estado_region')) {
            $estados = DB::table('estados')->pluck('id', 'nombre');
            foreach ($estados as $nombre => $id) {
                DB::table('clientes')
                    ->whereNull('estado_id')
                    ->whereRaw('LOWER(TRIM(estado_region)) = ?', [mb_strtolower($nombre)])
                    ->update(['estado_id' => $id]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clientes') && Schema::hasColumn('clientes', 'estado_id')) {
            Schema::table('clientes', function (Blueprint $table) {
                $table->dropConstrainedForeignId('estado_id');
            });
        }

        Schema::dropIfExists('estados');
    }
};
