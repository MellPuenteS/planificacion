<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_tematicos', function (Blueprint $table) {
            // 🔑 Usamos 'string' porque la tabla chumano_cargos usa 'character' en su ID
            $table->string('cargo_id')
                  ->nullable()
                  ->after('titulo');
            
            // Creamos la llave foránea manualmente para asegurar el tipo
            $table->foreign('cargo_id')
                  ->references('id')
                  ->on('chumano_cargos')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('plan_tematicos', function (Blueprint $table) {
            $table->dropForeign(['cargo_id']);
            $table->dropColumn('cargo_id');
        });
    }
};