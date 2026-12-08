<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cliente_biometric_devices')) {
            Schema::create('cliente_biometric_devices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
                $table->string('device_id', 120);
                $table->string('device_name', 120)->nullable();
                $table->string('platform', 20)->default('android');
                $table->string('biometric_secret_hash', 64);
                $table->boolean('activo')->default(true);
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();

                $table->unique(['cliente_id', 'device_id'], 'cliente_biometric_unique_device');
                $table->index(['device_id', 'activo']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente_biometric_devices');
    }
};
