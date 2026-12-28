<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('area_aliases', function (Blueprint $table): void {
            $table->id();
            $table->ulid('area_id');
            $table->string('alias', 120);
            $table->timestamps();

            $table->foreign('area_id')
                ->references('id')
                ->on('chumano_areas')
                ->cascadeOnDelete();
            $table->unique(['area_id', 'alias']);
            $table->index('alias');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('area_aliases');
    }
};
