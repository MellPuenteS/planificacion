<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_temas', function (Blueprint $table) {
            if (!Schema::hasColumn('plan_temas', 'ponente_texto')) {
                $table->string('ponente_texto')->nullable()->after('cargo_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plan_temas', function (Blueprint $table) {
            $table->dropColumn('ponente_texto');
        });
    }
};