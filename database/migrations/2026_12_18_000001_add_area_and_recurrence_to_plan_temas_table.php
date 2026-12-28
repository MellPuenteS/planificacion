<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_temas', function (Blueprint $table) {
            if (!Schema::hasColumn('plan_temas', 'area_id')) {
                $table->foreignUlid('area_id')->nullable()->after('titulo')
                      ->constrained('chumano_areas')->nullOnDelete();
            }

            if (!Schema::hasColumn('plan_temas', 'es_recurrente')) {
                $table->boolean('es_recurrente')->default(false)->after('area_id');
            }

            if (!Schema::hasColumn('plan_temas', 'categoria')) {
                $table->string('categoria', 20)->default('general')->after('es_recurrente');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plan_temas', function (Blueprint $table) {
            if (Schema::hasColumn('plan_temas', 'area_id')) {
                $table->dropForeign(['area_id']);
            }
            $table->dropColumn(array_filter(
                ['area_id', 'es_recurrente', 'categoria'],
                fn (string $column) => Schema::hasColumn('plan_temas', $column)
            ));
        });
    }
};