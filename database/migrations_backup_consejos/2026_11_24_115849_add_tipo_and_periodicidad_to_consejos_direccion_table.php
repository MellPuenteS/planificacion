<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consejos_direccion', function (Blueprint $table) {
            // Solo agregamos si no existen (para no romper tu BD actual)
            if (!Schema::hasColumn('consejos_direccion', 'tipo')) {
                $table->string('tipo', 20)->default('extraordinario')->after('lugar');
            }
            if (!Schema::hasColumn('consejos_direccion', 'periodicidad')) {
                $table->string('periodicidad', 20)->nullable()->after('tipo');
            }
            if (!Schema::hasColumn('consejos_direccion', 'frecuencia_meses')) {
                $table->unsignedInteger('frecuencia_meses')->nullable()->after('periodicidad');
            }
            if (!Schema::hasColumn('consejos_direccion', 'involucrados')) {
                $table->json('involucrados')->nullable()->after('frecuencia_meses');
            }
        });
    }

    public function down(): void
    {
        Schema::table('consejos_direccion', function (Blueprint $table) {
            $table->dropColumn(['tipo', 'periodicidad', 'frecuencia_meses', 'involucrados']);
        });
    }
};