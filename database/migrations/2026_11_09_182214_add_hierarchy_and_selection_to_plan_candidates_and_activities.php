<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actividades_candidatas', function (Blueprint $table): void {
            $table->text('grupo')->nullable();
            $table->text('subgrupo')->nullable();
            $table->string('numero_fuente', 32)->nullable();
            $table->text('actividad_padre')->nullable();
            $table->string('lugar_fuente')->nullable();
            $table->boolean('entidad_detectada')->default(true);
            $table->boolean('seleccionada')->default(true);
        });

        Schema::table('actividades', function (Blueprint $table): void {
            $table->text('grupo')->nullable();
            $table->text('subgrupo')->nullable();
            $table->string('numero_fuente', 32)->nullable();
            $table->text('actividad_padre')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropColumn(['grupo', 'subgrupo', 'numero_fuente', 'actividad_padre']);
        });

        Schema::table('actividades_candidatas', function (Blueprint $table): void {
            $table->dropColumn([
                'grupo',
                'subgrupo',
                'numero_fuente',
                'actividad_padre',
                'lugar_fuente',
                'entidad_detectada',
                'seleccionada',
            ]);
        });
    }
};
