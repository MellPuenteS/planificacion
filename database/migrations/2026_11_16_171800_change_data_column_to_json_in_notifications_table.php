<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite no soporta ALTER COLUMN ... TYPE/DROP DEFAULT. Las pruebas
        // usan SQLite en memoria y no necesitan este ajuste de PostgreSQL.
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        // 1. Quitar el default (si lo tiene) para poder cambiar el tipo
        DB::statement('ALTER TABLE notifications ALTER COLUMN data DROP DEFAULT');

        // 2. Cambiar el tipo a json con CAST explícito (lo que pide PostgreSQL)
        DB::statement('ALTER TABLE notifications ALTER COLUMN data TYPE json USING data::json');

        // 3. Volver a poner el default como JSON vacío
        DB::statement("ALTER TABLE notifications ALTER COLUMN data SET DEFAULT '{}'::json");

        // 4. Asegurar NOT NULL (Filament lo espera)
        DB::statement('ALTER TABLE notifications ALTER COLUMN data SET NOT NULL');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('ALTER TABLE notifications ALTER COLUMN data DROP DEFAULT');
        DB::statement('ALTER TABLE notifications ALTER COLUMN data TYPE text USING data::text');
        DB::statement("ALTER TABLE notifications ALTER COLUMN data SET DEFAULT ''");
    }
};