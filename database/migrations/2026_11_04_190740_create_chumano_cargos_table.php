<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chumano_cargos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('chumano_escala_salarials', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('grupo')->unique();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chumano_escala_salarials');
        Schema::dropIfExists('chumano_cargos');
    }
};
