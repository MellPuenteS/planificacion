<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acuerdos', function (Blueprint $table) {
            // Ya tienes area_id en tu modelo, pero aseguramos que exista en la BD
            if (!Schema::hasColumn('acuerdos', 'area_id')) {
                $table->foreignUlid('area_id')->nullable()->after('consejo_direccion_id')
                      ->constrained('chumano_areas')->nullOnDelete();
            }
            
            // Para clasificar el acuerdo
            $table->string('tipo', 20)->default('general')->after('descripcion');
        });
    }

    public function down(): void
    {
        Schema::table('acuerdos', function (Blueprint $table) {
            if (Schema::hasColumn('acuerdos', 'area_id')) {
                $table->dropForeign(['area_id']);
                $table->dropColumn('area_id');
            }
            $table->dropColumn('tipo');
        });
    }
};