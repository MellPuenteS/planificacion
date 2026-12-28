<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consejos_direccion', function (Blueprint $table) {
            $table->id();

            $table->dateTime('fecha_hora');
            $table->string('lugar')->nullable();
            $table->string('estado')->default('programado');

            // area_id es string/UUID por chumano_areas
            $table->string('area_id')->nullable();
            $table->foreign('area_id')
                ->references('id')
                ->on('chumano_areas')
                ->nullOnDelete();

            $table->string('tipo', 20)->default('extraordinario');
            $table->string('periodicidad', 20)->nullable();
            $table->unsignedInteger('frecuencia_meses')->nullable();
            $table->json('involucrados')->nullable();
            $table->unsignedInteger('frecuencia_personalizada')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consejos_direccion');
    }
};