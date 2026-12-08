<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moto_unidad_fotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('moto_unidad_id')->constrained('moto_unidades')->cascadeOnDelete();
            $table->string('ruta');
            $table->string('descripcion')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moto_unidad_fotos');
    }
};
