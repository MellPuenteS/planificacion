<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('consejo_direccion_id')->nullable();
            $table->unsignedBigInteger('acuerdo_id')->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('tipo_alerta')->nullable();
            $table->dateTime('fecha_envio')->nullable();
            $table->string('canal')->default('panel');
            $table->string('estado')->default('pendiente');
            $table->text('mensaje')->nullable();
            $table->timestamps();

            $table->index(['acuerdo_id', 'estado']);
            $table->index(['usuario_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};