<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documentos_planificacion', function (Blueprint $table): void {
            // Política de confidencialidad del Plan Anual de Actividades:
            // solo se conservan en la base de datos las actividades que
            // coinciden con el filtro (y sus capítulos/grupos contenedores).
            $table->boolean('guardar_solo_coincidencias')->default(false);
            // El archivo original se elimina del disco privado al terminar
            // la importación; nunca se conserva el documento completo.
            $table->boolean('eliminar_archivo_origen')->default(false);
            $table->timestamp('archivo_eliminado_en')->nullable();
            // Trazabilidad de la reducción: filas leídas del archivo y filas
            // que realmente quedaron almacenadas.
            $table->unsignedInteger('filas_leidas')->nullable();
            $table->unsignedInteger('filas_guardadas')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('documentos_planificacion', function (Blueprint $table): void {
            $table->dropColumn([
                'guardar_solo_coincidencias',
                'eliminar_archivo_origen',
                'archivo_eliminado_en',
                'filas_leidas',
                'filas_guardadas',
            ]);
        });
    }
};
