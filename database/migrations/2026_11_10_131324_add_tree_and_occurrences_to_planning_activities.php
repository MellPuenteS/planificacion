<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('superior_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->index('superior_id');
        });

        Schema::table('actividades_candidatas', function (Blueprint $table): void {
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('actividades_candidatas')
                ->cascadeOnDelete();
            $table->string('nivel', 32)->nullable();
            $table->string('tipo', 32)->nullable();
            $table->string('ruta', 512)->nullable();
            $table->unsignedInteger('orden')->nullable();
            $table->unsignedInteger('fila_fuente')->nullable();
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->text('dirige_texto')->nullable();
            $table->text('participantes_texto')->nullable();
            $table->boolean('coincide_filtro')->default(true);
            $table->string('seleccion', 16)->default('auto');
            $table->json('alertas_importacion')->nullable();
            $table->index(['documento_planificacion_id', 'parent_id', 'orden'], 'candidatas_documento_parent_order_index');
            $table->index(['documento_planificacion_id', 'ruta'], 'candidatas_documento_route_index');
        });

        Schema::create('candidata_ocurrencias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actividad_candidata_id')
                ->constrained('actividades_candidatas')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('mes');
            $table->unsignedTinyInteger('dia_inicio');
            $table->unsignedTinyInteger('dia_fin')->nullable();
            $table->string('texto_original', 50);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->unique(
                ['actividad_candidata_id', 'mes', 'dia_inicio', 'dia_fin'],
                'candidata_ocurrencia_date_unique',
            );
            $table->index(['actividad_candidata_id', 'mes', 'orden'], 'candidata_ocurrencias_month_order_index');
        });

        Schema::table('actividades', function (Blueprint $table): void {
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('actividades')
                ->cascadeOnDelete();
            $table->unsignedInteger('orden')->nullable();
            $table->string('nivel', 32)->nullable();
            $table->string('ruta', 512)->nullable();
            $table->foreignId('origen_actividad_id')
                ->nullable()
                ->constrained('actividades')
                ->nullOnDelete();
            $table->boolean('solo_lectura')->default(false);
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->index(['plan_trabajo_id', 'parent_id', 'orden'], 'actividades_plan_parent_order_index');
            $table->index(['plan_trabajo_id', 'ruta'], 'actividades_plan_route_index');
        });

        Schema::create('actividad_ocurrencias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actividad_id')->constrained('actividades')->cascadeOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->string('lugar')->nullable();
            $table->string('estado', 32)->default('pendiente');
            $table->timestamps();

            $table->index(['actividad_id', 'fecha_inicio'], 'actividad_ocurrencias_activity_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actividad_ocurrencias');
        Schema::dropIfExists('candidata_ocurrencias');

        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropIndex('actividades_plan_parent_order_index');
            $table->dropIndex('actividades_plan_route_index');
            $table->dropConstrainedForeignId('parent_id');
            $table->dropConstrainedForeignId('origen_actividad_id');
            $table->dropColumn(['orden', 'nivel', 'ruta', 'solo_lectura', 'hora_inicio', 'hora_fin']);
        });

        Schema::table('actividades_candidatas', function (Blueprint $table): void {
            $table->dropIndex('candidatas_documento_parent_order_index');
            $table->dropIndex('candidatas_documento_route_index');
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn([
                'nivel',
                'tipo',
                'ruta',
                'orden',
                'fila_fuente',
                'hora_inicio',
                'hora_fin',
                'dirige_texto',
                'participantes_texto',
                'coincide_filtro',
                'seleccion',
                'alertas_importacion',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['superior_id']);
            $table->dropConstrainedForeignId('superior_id');
        });
    }
};
