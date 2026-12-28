<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_meses', function (Blueprint $table): void {
            // Modelo No. 2 (plan mensual, director) y Modelo No. 3
            // (plan individual, especialista).
            $table->string('tipo', 16)->default('mensual')->index();
            $table->string('entidad')->nullable();
            $table->json('tareas_principales')->nullable();
            $table->text('valoracion_cualitativa')->nullable();
            $table->timestamp('reportado_en')->nullable();
        });

        Schema::table('plan_items', function (Blueprint $table): void {
            $table->string('numero', 16)->nullable();
            $table->string('lugar')->nullable();
            $table->string('dirige')->nullable();
            $table->text('participantes')->nullable();
            $table->text('observaciones')->nullable();
            // Tareas incorporadas al mes que no estaban en el plan (extraplan).
            $table->boolean('es_nueva')->default(false);
            $table->index(['plan_mes_id', 'es_nueva']);
        });

        // Las filas ya cargadas heredan el tipo del plan al que pertenecen.
        DB::table('plan_meses')
            ->join('planes_trabajo', 'planes_trabajo.id', '=', 'plan_meses.plan_trabajo_id')
            ->where('planes_trabajo.tipo', 'individual')
            ->update(['plan_meses.tipo' => 'individual']);

        Schema::create('puntualizaciones', function (Blueprint $table): void {
            $table->id();
            // Plan Anual de Actividades (PAA) del que se parte. Puede quedar
            // vacío cuando la propuesta se confecciona manualmente.
            $table->foreignId('plan_trabajo_id')->nullable()->constrained('planes_trabajo')->nullOnDelete();
            $table->foreignUlid('area_id')->nullable()->constrained('chumano_areas')->nullOnDelete();
            $table->unsignedSmallInteger('anio');
            $table->unsignedTinyInteger('mes');
            $table->string('estado', 16)->default('borrador');
            $table->string('elaborado_por')->nullable();
            $table->string('elaborado_por_cargo')->nullable();
            $table->string('aprobado_por')->nullable();
            $table->string('aprobado_por_cargo')->nullable();
            $table->timestamps();

            $table->unique(['plan_trabajo_id', 'area_id', 'anio', 'mes'], 'puntualizaciones_periodo_unique');
            $table->index(['anio', 'mes', 'estado']);
        });

        Schema::create('puntualizacion_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('puntualizacion_id')->constrained('puntualizaciones')->cascadeOnDelete();
            $table->foreignId('actividad_id')->nullable()->constrained('actividades')->nullOnDelete();
            $table->string('numero', 16)->nullable();
            $table->string('capitulo')->nullable();
            $table->text('descripcion');
            // Columnas (4), (5) y (6): datos del PAA.
            $table->date('fecha_planificada')->nullable();
            $table->time('hora_planificada')->nullable();
            $table->string('lugar_planificado')->nullable();
            // Columna (7): M = modificada, P = pospuesta, E = eliminada,
            // NT = nueva tarea. Vacío = se mantiene tal cual.
            $table->string('modificacion', 2)->nullable();
            // Columnas (8) a (12): datos puntualizados.
            $table->date('fecha_puntualizada')->nullable();
            $table->time('hora_puntualizada')->nullable();
            $table->string('lugar_puntualizado')->nullable();
            $table->string('dirigente')->nullable();
            $table->text('participantes')->nullable();
            $table->text('observaciones')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index(['puntualizacion_id', 'orden']);
            $table->index(['puntualizacion_id', 'modificacion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('puntualizacion_items');
        Schema::dropIfExists('puntualizaciones');

        Schema::table('plan_items', function (Blueprint $table): void {
            $table->dropIndex(['plan_mes_id', 'es_nueva']);
            $table->dropColumn([
                'numero',
                'lugar',
                'dirige',
                'participantes',
                'observaciones',
                'es_nueva',
            ]);
        });

        Schema::table('plan_meses', function (Blueprint $table): void {
            $table->dropIndex(['tipo']);
            $table->dropColumn([
                'tipo',
                'entidad',
                'tareas_principales',
                'valoracion_cualitativa',
                'reportado_en',
            ]);
        });
    }
};
