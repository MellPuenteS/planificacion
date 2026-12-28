<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estructura_plan_anual_nodos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('estructura_plan_anual_nodos')
                ->cascadeOnDelete();
            $table->string('nivel', 20);
            $table->text('nombre');
            $table->string('clave', 64);
            $table->unsignedInteger('orden')->default(0);
            $table->text('ruta')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['parent_id', 'clave'], 'estructura_nodo_parent_clave_unique');
            $table->index(['nivel', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estructura_plan_anual_nodos');
    }
};
