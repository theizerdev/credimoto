<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pago_reportes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('contrato_id')->constrained('contratos')->cascadeOnDelete();
            $table->foreignId('plan_pago_id')->nullable()->constrained('plan_pagos')->nullOnDelete();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('sucursal_id')->nullable()->constrained('sucursales')->nullOnDelete();
            $table->string('metodo_pago', 40);
            $table->string('banco_origen', 100)->nullable();
            $table->string('referencia', 80);
            $table->decimal('monto_usd', 10, 2);
            $table->decimal('monto_bs', 14, 2)->nullable();
            $table->decimal('tasa_cambio', 10, 4)->nullable();
            $table->date('fecha_pago');
            $table->string('comprobante_path')->nullable();
            $table->text('notas')->nullable();
            $table->enum('estado', ['pendiente', 'aprobado', 'rechazado'])->default('pendiente');
            $table->text('motivo_rechazo')->nullable();
            $table->foreignId('pago_id')->nullable()->constrained('pagos')->nullOnDelete();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revisado_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['cliente_id', 'estado']);
            $table->index(['empresa_id', 'estado']);
            $table->index(['referencia', 'empresa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pago_reportes');
    }
};
