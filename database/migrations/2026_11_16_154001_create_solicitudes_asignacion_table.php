<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_asignacion', function (Blueprint $table) {
            $table->id();
            
            // Relación con la actividad original que se quiere asignar
            $table->foreignId('actividad_origen_id')->constrained('actividades')->onDelete('cascade');
            
            // Quién asigna (Jefe, Especialista A, Admin)
            $table->foreignId('asignador_id')->constrained('users');
            
            // A quién se le asigna (el Especialista A de la otra área)
            $table->foreignId('destinatario_id')->constrained('users');
            
            // Estado del flujo
            $table->enum('estado', ['pendiente', 'aceptada', 'rechazada'])->default('pendiente');
            
            // Por si se rechaza
            $table->text('motivo_rechazo')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_asignacion');
    }
};