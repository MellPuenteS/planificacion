<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chumano_areas', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->ulid('parent_id')->nullable();
            $table->ulid('cla_id')->nullable();
            $table->unsignedBigInteger('legacy_area_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::table('chumano_areas', function (Blueprint $table) {
            $table->index('parent_id');
            $table->index('cla_id');

            $table->foreign('parent_id')
                ->references('id')
                ->on('chumano_areas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chumano_areas');
    }
};
