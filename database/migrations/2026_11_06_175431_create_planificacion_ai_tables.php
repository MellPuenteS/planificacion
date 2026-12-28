<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('documentos_planificacion', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subido_por')->constrained('users')->restrictOnDelete();
            $table->string('nombre');
            $table->string('archivo_path');
            $table->string('disco')->default('local');
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size');
            $table->unsignedSmallInteger('anio');
            $table->json('area_filter_ids')->nullable();
            $table->boolean('solo_estrategicas')->default(false);
            $table->boolean('excluir_duplicadas')->default(true);
            $table->string('estado')->default('cargado');
            $table->text('azure_operation_url')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('procesado_en')->nullable();
            $table->timestamps();

            $table->index(['anio', 'estado']);
        });

        Schema::create('actividades_candidatas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('documento_planificacion_id')
                ->constrained('documentos_planificacion')
                ->cascadeOnDelete();
            $table->text('objetivo');
            $table->text('actividad');
            $table->string('responsable')->nullable();
            $table->string('departamento')->nullable();
            $table->string('categoria', 32);
            $table->boolean('es_estrategica')->default(false);
            $table->string('periodo', 7)->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->string('indicador')->nullable();
            $table->text('recursos')->nullable();
            $table->text('observaciones')->nullable();
            $table->text('texto_fuente')->nullable();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('area_id')->nullable()->constrained('chumano_areas')->nullOnDelete();
            $table->string('estado', 32)->default('pendiente');
            $table->text('motivo_exclusion')->nullable();
            $table->text('revision_nota')->nullable();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revisado_en')->nullable();
            $table->char('contenido_hash', 64);
            $table->foreignId('actividad_generada_id')->nullable()
                ->constrained('actividades')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['documento_planificacion_id', 'contenido_hash']);
            $table->index(['estado', 'documento_planificacion_id']);
            $table->index(['periodo', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('actividades_candidatas');
        Schema::dropIfExists('documentos_planificacion');
    }
};
