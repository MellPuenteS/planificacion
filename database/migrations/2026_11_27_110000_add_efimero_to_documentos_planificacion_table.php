<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documentos_planificacion', function (Blueprint $table): void {
            // Importación efímera: el documento solo vive mientras el usuario
            // trabaja en la ventana de selección. No aparece en el listado y
            // se borra completo (archivo, candidatas y registro) al guardar.
            $table->boolean('efimero')->default(false);
            // Momento en que una importación abandonada debe limpiarse sola.
            $table->timestamp('expira_en')->nullable();

            $table->index(['efimero', 'expira_en']);
        });
    }

    public function down(): void
    {
        Schema::table('documentos_planificacion', function (Blueprint $table): void {
            $table->dropIndex(['efimero', 'expira_en']);
            $table->dropColumn(['efimero', 'expira_en']);
        });
    }
};
