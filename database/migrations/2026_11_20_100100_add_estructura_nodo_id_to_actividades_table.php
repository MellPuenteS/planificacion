<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->foreignId('estructura_nodo_id')
                ->nullable()
                ->after('parent_id')
                ->constrained('estructura_plan_anual_nodos')
                ->nullOnDelete();

            $table->index(
                ['plan_trabajo_id', 'estructura_nodo_id'],
                'actividades_plan_estructura_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropIndex('actividades_plan_estructura_index');
            $table->dropConstrainedForeignId('estructura_nodo_id');
        });
    }
};
