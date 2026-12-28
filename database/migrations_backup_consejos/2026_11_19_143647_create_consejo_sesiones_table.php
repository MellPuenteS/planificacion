<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consejo_sesiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consejo_direccion_id')->constrained('consejos_direccion')->cascadeOnDelete();
            $table->dateTime('fecha_hora');
            $table->string('lugar')->nullable();
            $table->string('estado')->default('programada'); // programada, realizada, cancelada
            $table->timestamps();
            
            $table->index(['consejo_direccion_id', 'fecha_hora']);
        });

        // Tabla pivote para invitados de cada sesión
        Schema::create('consejo_sesion_invitados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consejo_sesion_id')->constrained('consejo_sesiones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            
            $table->unique(['consejo_sesion_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consejo_sesion_invitados');
        Schema::dropIfExists('consejo_sesiones');
    }
};