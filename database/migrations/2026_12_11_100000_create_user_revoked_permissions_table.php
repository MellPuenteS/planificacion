<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permisos que el usuario hereda de su rol pero que se le han revocado
     * de forma individual. Permite que cada usuario tenga un subconjunto
     * de los permisos de su rol sin afectar a los demás usuarios.
     */
    public function up(): void
    {
        Schema::create('user_revoked_permissions', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['user_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_revoked_permissions');
    }
};
