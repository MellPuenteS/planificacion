<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('plan_items', 'consejo_sesion_id')) {
            return;
        }

        Schema::table('plan_items', function (Blueprint $table) {
            $table->foreignId('consejo_sesion_id')
                ->nullable()
                ->constrained('consejo_sesiones')
                ->nullOnDelete()
                ->after('plan_mes_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('plan_items', 'consejo_sesion_id')) {
            return;
        }

        Schema::table('plan_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('consejo_sesion_id');
        });
    }
};