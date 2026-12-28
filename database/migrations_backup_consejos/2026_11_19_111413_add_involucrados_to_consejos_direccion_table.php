<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consejos_direccion', function (Blueprint $table) {
            // Guardaremos un JSON con los IDs de los usuarios o áreas involucradas
            $table->json('involucrados')->nullable()->after('frecuencia_meses');
            // El número que ingresa el usuario para la periodicidad personalizada
            $table->unsignedInteger('frecuencia_personalizada')->nullable()->after('involucrados');
        });
    }

    public function down(): void
    {
        Schema::table('consejos_direccion', function (Blueprint $table) {
            $table->dropColumn(['involucrados', 'frecuencia_personalizada']);
        });
    }
};