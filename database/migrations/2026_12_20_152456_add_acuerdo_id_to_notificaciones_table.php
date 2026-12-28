<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notificaciones', function (Blueprint $table) {
            if (!Schema::hasColumn('notificaciones', 'acuerdo_id')) {
                $table->foreignId('acuerdo_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('acuerdos')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('notificaciones', 'consejo_direccion_id')) {
                $table->foreignId('consejo_direccion_id')
                    ->nullable()
                    ->after('acuerdo_id')
                    ->constrained('consejos_direccion')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('notificaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('acuerdo_id');
            $table->dropConstrainedForeignId('consejo_direccion_id');
        });
    }
};