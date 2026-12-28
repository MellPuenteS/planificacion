<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acuerdo_chequeos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acuerdo_id')
                ->constrained('acuerdos')
                ->cascadeOnDelete();
            $table->foreignId('consejo_direccion_id')
                ->constrained('consejos_direccion')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['acuerdo_id', 'consejo_direccion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acuerdo_chequeos');
    }
};