<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estructura_plan_anual_nodos', function (Blueprint $table): void {
            $table->foreignId('plan_trabajo_id')
                ->nullable()
                ->constrained('planes_trabajo')
                ->cascadeOnDelete();
            $table->index(
                ['plan_trabajo_id', 'parent_id', 'orden'],
                'estructura_nodo_plan_parent_orden_index',
            );
        });

        Schema::table('actividades', function (Blueprint $table): void {
            $table->string('distintivo', 100)->nullable();
        });

        Schema::table('estructura_plan_anual_nodos', function (Blueprint $table): void {
            $table->dropUnique('estructura_nodo_parent_clave_ocurrencia_unique');
        });
        DB::statement(
            'CREATE UNIQUE INDEX estructura_nodo_global_parent_clave_ocurrencia_unique
            ON estructura_plan_anual_nodos (parent_id, clave, ocurrencia)
            WHERE plan_trabajo_id IS NULL',
        );
        DB::statement(
            'CREATE UNIQUE INDEX estructura_nodo_plan_parent_clave_ocurrencia_unique
            ON estructura_plan_anual_nodos (plan_trabajo_id, parent_id, clave, ocurrencia)
            WHERE plan_trabajo_id IS NOT NULL',
        );
    }

    public function down(): void
    {
        if (DB::table('estructura_plan_anual_nodos')->whereNotNull('plan_trabajo_id')->exists()
            || DB::table('actividades')->whereNotNull('distintivo')->exists()) {
            throw new RuntimeException(
                'Cannot roll back plan-specific groups or badges without deleting user data.',
            );
        }

        DB::statement('DROP INDEX IF EXISTS estructura_nodo_global_parent_clave_ocurrencia_unique');
        DB::statement('DROP INDEX IF EXISTS estructura_nodo_plan_parent_clave_ocurrencia_unique');
        Schema::table('estructura_plan_anual_nodos', function (Blueprint $table): void {
            $table->unique(
                ['parent_id', 'clave', 'ocurrencia'],
                'estructura_nodo_parent_clave_ocurrencia_unique',
            );
        });

        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropColumn('distintivo');
        });

        Schema::table('estructura_plan_anual_nodos', function (Blueprint $table): void {
            $table->dropIndex('estructura_nodo_plan_parent_orden_index');
            $table->dropConstrainedForeignId('plan_trabajo_id');
        });
    }
};
