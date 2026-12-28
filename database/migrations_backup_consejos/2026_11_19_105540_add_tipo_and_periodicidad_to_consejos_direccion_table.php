<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consejos_direccion', function (Blueprint $table) {
            // 'ordinario' (de entidad) o 'extraordinario'
            $table->string('tipo', 20)->default('extraordinario')->after('lugar');
            // 'semanal', 'quincenal', 'mensual', 'cada_x_meses'
            $table->string('periodicidad', 20)->nullable()->after('tipo');
            // Si es 'cada_x_meses', ¿cuántos?
            $table->unsignedInteger('frecuencia_meses')->nullable()->after('periodicidad');
        });
    }

    public function down(): void
    {
        Schema::table('consejos_direccion', function (Blueprint $table) {
            $table->dropColumn(['tipo', 'periodicidad', 'frecuencia_meses']);
        });
    }
};