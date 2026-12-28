<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acuerdos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('consejo_direccion_id')
    ->nullable()
    ->constrained('consejos_direccion')
    ->nullOnDelete();

            $table->unsignedBigInteger('consejo_chequeo_id')->nullable();
            $table->foreign('consejo_chequeo_id')
                ->references('id')
                ->on('consejos_direccion')
                ->nullOnDelete();

            // area_id string/UUID/ULID según chumano_areas.id
            $table->string('area_id')->nullable();
            $table->foreign('area_id')
                ->references('id')
                ->on('chumano_areas')
                ->nullOnDelete();

            $table->text('descripcion');

            $table->foreignId('responsable_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->date('fecha_creacion')->nullable();
            $table->date('fecha_cumplimiento')->nullable();
            $table->date('fecha_cumplimiento_original')->nullable();

            $table->string('estado')->default('pendiente');
            $table->string('tipo', 20)->default('general');
            $table->string('origen')->nullable();

            $table->unsignedInteger('numero')->nullable();
            $table->unsignedInteger('numero_anterior')->nullable();
            $table->unsignedInteger('anio')->nullable();

            $table->boolean('es_fijo')->default(false);
            $table->unsignedInteger('veces_extendido')->default(0);
            $table->unsignedInteger('veces_no_cumplido')->default(0);

            $table->text('observaciones')->nullable();

            $table->foreignId('acuerdo_padre_id')
                ->nullable()
                ->constrained('acuerdos')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['anio', 'numero'], 'acuerdos_anio_numero_unique');
            $table->index(['consejo_direccion_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acuerdos');
    }
};