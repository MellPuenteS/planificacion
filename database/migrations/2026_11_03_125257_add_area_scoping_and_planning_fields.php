<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('planes_trabajo', function (Blueprint $table) {
            $table->string('tipo');
            $table->unsignedSmallInteger('anio');
            $table->string('mes')->nullable();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->string('estado')->default('borrador');
        });

        Schema::table('objetivos', function (Blueprint $table) {
            $table->foreignId('plan_trabajo_id')->constrained('planes_trabajo')->cascadeOnDelete();
            $table->text('descripcion');
            $table->string('lineamiento')->nullable();
            $table->string('indicador')->nullable();
            $table->string('um')->nullable();
            $table->string('meta')->nullable();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('actividades', function (Blueprint $table) {
            $table->foreignId('plan_trabajo_id')->constrained('planes_trabajo')->cascadeOnDelete();
            $table->foreignId('objetivo_id')->nullable()->constrained()->nullOnDelete();
            $table->string('capitulo')->nullable();
            $table->text('descripcion');
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->time('hora')->nullable();
            $table->string('lugar')->nullable();
            $table->string('dirige')->nullable();
            $table->text('participantes')->nullable();
            $table->string('estado')->default('pendiente');
            $table->string('tipo_modificacion')->nullable();
        });

        // ⚠️ Eliminados los bloques 9 (consejos_direccion), 10 (acuerdos) y 11 (plan_temas)
        // porque ya están creados con todas sus columnas en las migraciones del 17/12.

        // El bloque de notificaciones tenía FKs a consejos_direccion y acuerdos.
        // Si aún necesitas esas columnas en notificaciones, muévelo a una migración
        // posterior al 17/12. Si las notificaciones ya están cubiertas en otra migración,
        // comenta este bloque también.
        /*
        Schema::table('notificaciones', function (Blueprint $table) {
            $table->foreignId('consejo_direccion_id')->constrained('consejos_direccion')->cascadeOnDelete();
            $table->foreignId('acuerdo_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo_alerta');
            $table->dateTime('fecha_envio')->index();
            $table->string('canal')->default('panel');
            $table->string('estado')->default('pendiente');
            $table->text('mensaje');
            $table->index(['usuario_id', 'estado', 'fecha_envio']);
        });
        */
    }

    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('objetivo_id');
            $table->dropConstrainedForeignId('plan_trabajo_id');
            $table->dropColumn([
                'capitulo', 'descripcion', 'fecha_inicio', 'fecha_fin',
                'hora', 'lugar', 'dirige', 'participantes', 'estado', 'tipo_modificacion',
            ]);
        });

        Schema::table('objetivos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsable_id');
            $table->dropConstrainedForeignId('plan_trabajo_id');
            $table->dropColumn(['descripcion', 'lineamiento', 'indicador', 'um', 'meta']);
        });

        Schema::table('planes_trabajo', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
            $table->dropConstrainedForeignId('usuario_id');
            $table->dropColumn(['tipo', 'anio', 'mes', 'estado']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });

        Schema::dropIfExists('areas');
    }
};