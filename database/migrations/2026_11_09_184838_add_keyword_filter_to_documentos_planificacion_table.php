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
        Schema::table('documentos_planificacion', function (Blueprint $table) {
            $table->string('palabra_filtro', 100)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documentos_planificacion', function (Blueprint $table) {
            $table->dropColumn('palabra_filtro');
        });
    }
};
