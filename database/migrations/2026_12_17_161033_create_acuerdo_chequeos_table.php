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
                ->nullable()
                ->constrained('consejos_direccion')
                ->nullOnDelete();

            $table->date('fecha_chequeo');
            $table->string('resultado')->nullable();
            $table->text('observaciones')->nullable();
            $table->date('nueva_fecha_cumplimiento')->nullable();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['acuerdo_id', 'consejo_direccion_id'], 'acuerdo_chequeo_unico');        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acuerdo_chequeos');
    }
};