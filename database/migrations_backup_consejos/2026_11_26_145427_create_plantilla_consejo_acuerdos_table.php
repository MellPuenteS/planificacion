<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plantilla_consejo_acuerdos', function (Blueprint $table) {
            $table->id();
            
            // 🔑 El ID de chumano_areas es 'character' (string/UUID), no bigint
            $table->string('area_id')->nullable();
            $table->foreign('area_id')
                ->references('id')
                ->on('chumano_areas')
                ->nullOnDelete();
            
            $table->string('descripcion');
            $table->string('responsable_cargo')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plantilla_consejo_acuerdos');
    }
};