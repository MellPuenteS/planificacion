<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes_asignacion', function (Blueprint $table) {
            // Para encadenar reasignaciones (auditoría)
            $table->foreignId('solicitud_anterior_id')->nullable()->constrained('solicitudes_asignacion');
            
            // Fechas de auditoría
            $table->timestamp('aceptada_en')->nullable();
            $table->timestamp('rechazada_en')->nullable();
            
            // Para saber a quién se le envió originalmente (si fue a un grupo)
            $table->text('nota_reasignacion')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_asignacion', function (Blueprint $table) {
            $table->dropForeign(['solicitud_anterior_id']);
            $table->dropColumn(['solicitud_anterior_id', 'aceptada_en', 'rechazada_en', 'nota_reasignacion']);
        });
    }
};