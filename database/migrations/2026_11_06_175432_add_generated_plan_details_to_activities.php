<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->foreignId('responsable_id')->nullable()->after('dirige')
                ->constrained('users')->nullOnDelete();
            $table->string('responsable_text')->nullable()->after('responsable_id');
            $table->string('periodo', 7)->nullable()->after('fecha_fin');
            $table->string('indicador')->nullable()->after('periodo');
            $table->text('recursos')->nullable()->after('indicador');
            $table->text('observaciones')->nullable()->after('recursos');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('responsable_id');
            $table->dropColumn(['responsable_text', 'periodo', 'indicador', 'recursos', 'observaciones']);
        });
    }
};
