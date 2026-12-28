<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Tabla pivote: columnas + PK + unique, SIN FKs inline.
        Schema::create('chumano_area_cargo', function (Blueprint $table) {
            $table->id();
            $table->ulid('area_id');
            $table->ulid('cargo_id');
            $table->integer('plazas')->default(0);
            $table->string('categoria_ocupacional');
            $table->string('nivel_escolar')->nullable();
            $table->ulid('escala_salarial_id');
            $table->boolean('admin')->default(false);
            $table->timestamps();

            $table->unique(['area_id', 'cargo_id']);
            $table->index('cargo_id');
            $table->index('escala_salarial_id');
        });

        Schema::table('chumano_area_cargo', function (Blueprint $table) {
            $table->foreign('area_id')
                ->references('id')->on('chumano_areas')
                ->cascadeOnDelete();

            $table->foreign('cargo_id')
                ->references('id')->on('chumano_cargos')
                ->cascadeOnDelete();

            $table->foreign('escala_salarial_id')
                ->references('id')->on('chumano_escala_salarials')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chumano_area_cargo');
    }
};
