<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cuentas_bancarias')) {
            Schema::create('cuentas_bancarias', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
                $table->foreignId('sucursal_id')->nullable()->constrained('sucursales')->nullOnDelete();
                $table->enum('metodo_pago', ['pago_movil', 'transferencia']);
                $table->string('banco', 120);
                $table->string('codigo_banco', 10)->nullable();
                $table->string('titular', 160);
                $table->string('rif', 30);
                $table->string('telefono', 30)->nullable();
                $table->string('numero_cuenta', 40)->nullable();
                $table->string('tipo_cuenta', 30)->nullable();
                $table->boolean('activo')->default(true);
                $table->string('notas', 255)->nullable();
                $table->timestamps();

                $table->index(['empresa_id', 'metodo_pago', 'activo'], 'cuentas_bancarias_empresa_metodo_idx');
            });
        }

        if (Schema::hasTable('pago_reportes')) {
            Schema::table('pago_reportes', function (Blueprint $table) {
                if (!Schema::hasColumn('pago_reportes', 'cuenta_bancaria_id')) {
                    $table->foreignId('cuenta_bancaria_id')
                        ->nullable()
                        ->after('plan_pago_id')
                        ->constrained('cuentas_bancarias')
                        ->nullOnDelete();
                }

                if (!Schema::hasColumn('pago_reportes', 'cuotas_cubiertas')) {
                    $table->unsignedTinyInteger('cuotas_cubiertas')
                        ->default(1)
                        ->after('cuenta_bancaria_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pago_reportes')) {
            Schema::table('pago_reportes', function (Blueprint $table) {
                if (Schema::hasColumn('pago_reportes', 'cuenta_bancaria_id')) {
                    $table->dropConstrainedForeignId('cuenta_bancaria_id');
                }
                if (Schema::hasColumn('pago_reportes', 'cuotas_cubiertas')) {
                    $table->dropColumn('cuotas_cubiertas');
                }
            });
        }

        Schema::dropIfExists('cuentas_bancarias');
    }
};
