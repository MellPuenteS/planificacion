<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes_asignacion', function (Blueprint $table) {
            // Solo agregar timestamps si no existen
            if (!Schema::hasColumn('solicitudes_asignacion', 'created_at')) {
                $table->timestamps();
            }
            
            if (!Schema::hasColumn('solicitudes_asignacion', 'resuelta_en')) {
                $table->timestamp('resuelta_en')->nullable()->after('estado');
            }
            
            if (!Schema::hasColumn('solicitudes_asignacion', 'resuelta_por_id')) {
                $table->foreignId('resuelta_por_id')->nullable()->after('resuelta_en')
                    ->constrained('users')->nullOnDelete();
            }
            
            // Los índices sí los agregamos (si fallan por duplicado, lo resolvemos luego)
            $table->index(['destinatario_id', 'estado']);
            $table->index(['asignador_id', 'estado']);
            $table->index(['actividad_origen_id', 'estado']);
        });

        Schema::table('actividades', function (Blueprint $table) {
            if (!Schema::hasColumn('actividades', 'asignado_por_id')) {
                $table->foreignId('asignado_por_id')->nullable()->after('responsable_id')
                    ->constrained('users')->nullOnDelete();
            }
            
            if (!Schema::hasColumn('actividades', 'asignado_en')) {
                $table->timestamp('asignado_en')->nullable()->after('asignado_por_id');
            }
        });
    }

    public function down(): void
    {
        // Al revertir, solo borramos lo que agregamos nosotros
        Schema::table('actividades', function (Blueprint $table) {
            if (Schema::hasColumn('actividades', 'asignado_por_id')) {
                $table->dropConstrainedForeignId('asignado_por_id');
            }
            if (Schema::hasColumn('actividades', 'asignado_en')) {
                $table->dropColumn('asignado_en');
            }
        });

        Schema::table('solicitudes_asignacion', function (Blueprint $table) {
            // No borramos timestamps porque ya existían antes
            if (Schema::hasColumn('solicitudes_asignacion', 'resuelta_por_id')) {
                $table->dropConstrainedForeignId('resuelta_por_id');
            }
            if (Schema::hasColumn('solicitudes_asignacion', 'resuelta_en')) {
                $table->dropColumn('resuelta_en');
            }
            
            $table->dropIndex(['destinatario_id', 'estado']);
            $table->dropIndex(['asignador_id', 'estado']);
            $table->dropIndex(['actividad_origen_id', 'estado']);
        });
    }
};