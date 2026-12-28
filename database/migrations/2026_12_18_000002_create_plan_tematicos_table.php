<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_tematicos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            // Asumiendo que tu tabla se llama 'areas' y la llave es 'id'
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->string('ponente_cargo')->nullable();
            $table->boolean('es_comun')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_tematicos');
    }
};