<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consejo_direccion_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consejo_direccion_id')
                ->constrained('consejos_direccion')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['consejo_direccion_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consejo_direccion_user');
    }
};