<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documentos_planificacion', function (Blueprint $table): void {
            // Columna concreta donde se busca la palabra de filtro. Vacía o
            // «todas» mantiene el comportamiento anterior (buscar en todos
            // los campos de la actividad).
            $table->string('columna_filtro', 32)
                ->nullable()
                ->after('palabra_filtro');
        });
    }

    public function down(): void
    {
        Schema::table('documentos_planificacion', function (Blueprint $table): void {
            $table->dropColumn('columna_filtro');
        });
    }
};
