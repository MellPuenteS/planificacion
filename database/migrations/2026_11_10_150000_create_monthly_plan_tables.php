<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planes_trabajo', function (Blueprint $table): void {
            $table->string('ambito', 32)->nullable()->index();
        });

        Schema::create('plan_meses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_trabajo_id')->constrained('planes_trabajo')->cascadeOnDelete();
            $table->unsignedTinyInteger('mes');
            $table->string('elaborado_por')->nullable();
            $table->string('elaborado_por_cargo')->nullable();
            $table->string('aprobado_por')->nullable();
            $table->string('aprobado_por_cargo')->nullable();
            $table->string('estado', 16)->default('borrador');
            $table->timestamps();

            $table->unique(['plan_trabajo_id', 'mes']);
            $table->index(['plan_trabajo_id', 'estado']);
        });

        Schema::create('plan_rutinas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_trabajo_id')->constrained('planes_trabajo')->cascadeOnDelete();
            $table->text('descripcion');
            $table->json('dias_semana');
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['plan_trabajo_id', 'activo']);
        });

        Schema::create('plan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_mes_id')->constrained('plan_meses')->cascadeOnDelete();
            $table->date('fecha');
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->text('descripcion');
            $table->boolean('es_titular')->default(false);
            $table->string('estado', 16)->default('pendiente');
            $table->foreignId('objetivo_id')->nullable()->constrained('objetivos')->nullOnDelete();
            $table->foreignId('actividad_ocurrencia_id')->nullable()->constrained('actividad_ocurrencias')->nullOnDelete();
            $table->foreignId('plan_rutina_id')->nullable()->constrained('plan_rutinas')->nullOnDelete();
            $table->timestamps();

            $table->index(['plan_mes_id', 'fecha']);
        });

        Schema::table('objetivos', function (Blueprint $table): void {
            $table->foreignId('plan_mes_id')->nullable()->constrained('plan_meses')->nullOnDelete();
            $table->unsignedInteger('orden')->default(0);
        });

        DB::table('planes_trabajo')
            ->select(['id', 'tipo'])
            ->orderBy('id')
            ->chunkById(500, function ($plans): void {
                foreach ($plans as $plan) {
                    $ambito = match ($plan->tipo) {
                        'general' => 'entidad',
                        'area' => 'area',
                        'individual' => 'individual',
                        default => null,
                    };

                    if ($ambito !== null) {
                        DB::table('planes_trabajo')
                            ->where('id', $plan->id)
                            ->update(['ambito' => $ambito]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('objetivos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_mes_id');
            $table->dropColumn('orden');
        });

        Schema::dropIfExists('plan_items');
        Schema::dropIfExists('plan_rutinas');
        Schema::dropIfExists('plan_meses');

        Schema::table('planes_trabajo', function (Blueprint $table): void {
            $table->dropIndex(['ambito']);
            $table->dropColumn('ambito');
        });
    }
};
