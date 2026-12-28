<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_temas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('consejo_direccion_id')
                ->constrained('consejos_direccion')
                ->cascadeOnDelete();

            $table->foreignId('acuerdo_origen_id')
                ->nullable()
                ->constrained('acuerdos')
                ->nullOnDelete();

            $table->string('titulo');
            $table->unsignedInteger('orden')->default(0);

            $table->ulid('area_id')->nullable();
            $table->foreign('area_id')
                ->references('id')
                ->on('chumano_areas')
                ->nullOnDelete();

            // cargo_id ULID (coincide con chumano_cargos.id char(26))
            $table->ulid('cargo_id')->nullable();
            $table->foreign('cargo_id')
                ->references('id')
                ->on('chumano_cargos')
                ->nullOnDelete();

            // 🔑 Nuevo: todos los cargos/ponentes del tema (JSON)
            $table->json('cargos_ids')->nullable();

            $table->string('ponente_texto')->nullable();
            $table->boolean('es_recurrente')->default(false);
            $table->string('categoria')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_temas');
    }
};