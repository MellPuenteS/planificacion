<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->json('datos_fuente')->nullable();
        });

        Schema::table('actividades_candidatas', function (Blueprint $table): void {
            $table->json('datos_fuente')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('actividades_candidatas', function (Blueprint $table): void {
            $table->dropColumn('datos_fuente');
        });

        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropColumn('datos_fuente');
        });
    }
};
