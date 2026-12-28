<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acuerdos', function (Blueprint $table) {
            if (!Schema::hasColumn('acuerdos', 'consejo_chequeo_id')) {
                $table->unsignedBigInteger('consejo_chequeo_id')->nullable()->after('consejo_direccion_id');
                $table->foreign('consejo_chequeo_id')
                    ->references('id')
                    ->on('consejos_direccion')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('acuerdos', 'es_fijo')) {
                $table->boolean('es_fijo')->default(false)->after('tipo');
            }

            if (!Schema::hasColumn('acuerdos', 'numero_anterior')) {
                $table->unsignedInteger('numero_anterior')->nullable()->after('numero');
            }

            if (!Schema::hasColumn('acuerdos', 'veces_extendido')) {
                $table->unsignedInteger('veces_extendido')->default(0)->after('estado');
            }

            if (!Schema::hasColumn('acuerdos', 'veces_no_cumplido')) {
                $table->unsignedInteger('veces_no_cumplido')->default(0)->after('veces_extendido');
            }
        });

        Schema::table('acuerdos', function (Blueprint $table) {
            $table->unique(['anio', 'numero'], 'acuerdos_anio_numero_unique');
        });
    }

    public function down(): void
    {
        Schema::table('acuerdos', function (Blueprint $table) {
            $table->dropUnique('acuerdos_anio_numero_unique');
            $table->dropForeign(['consejo_chequeo_id']);
            $table->dropColumn([
                'consejo_chequeo_id',
                'es_fijo',
                'numero_anterior',
                'veces_extendido',
                'veces_no_cumplido',
            ]);
        });
    }
};