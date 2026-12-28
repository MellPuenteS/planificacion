<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consejos_direccion', function (Blueprint $table) {
            // 🔑 El ID de chumano_areas es string (UUID), no bigint
            $table->string('area_id')->nullable()->after('lugar');
            $table->foreign('area_id')
                ->references('id')
                ->on('chumano_areas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('consejos_direccion', function (Blueprint $table) {
            $table->dropForeign(['area_id']);
            $table->dropColumn('area_id');
        });
    }
};