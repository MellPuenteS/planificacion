<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('objetivos', function (Blueprint $table): void {
            // Un objetivo puede tener varios indicadores; una tarea solo
            // lleva su descripción y su lineamiento.
            $table->string('tipo', 16)->default('objetivo')->after('plan_mes_id');
        });

        Schema::create('objetivo_indicadores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('objetivo_id')->constrained('objetivos')->cascadeOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->string('indicador')->nullable();
            $table->string('um')->nullable();
            $table->string('meta')->nullable();
            $table->timestamps();

            $table->index(['objetivo_id', 'orden']);
        });

        // Las tareas de los planes mensuales no tienen indicadores propios.
        DB::table('objetivos')
            ->whereNotNull('plan_mes_id')
            ->where(function ($query): void {
                $query->whereNull('indicador')->orWhere('indicador', '');
            })
            ->where(function ($query): void {
                $query->whereNull('um')->orWhere('um', '');
            })
            ->where(function ($query): void {
                $query->whereNull('meta')->orWhere('meta', '');
            })
            ->update(['tipo' => 'tarea']);

        // Conserva los indicadores que ya existían en las columnas simples.
        DB::table('objetivos')
            ->select(['id', 'indicador', 'um', 'meta'])
            ->orderBy('id')
            ->chunkById(500, function ($objetivos): void {
                $rows = [];

                foreach ($objetivos as $objetivo) {
                    $indicador = trim((string) $objetivo->indicador);
                    $um = trim((string) $objetivo->um);
                    $meta = trim((string) $objetivo->meta);

                    if ($indicador === '' && $um === '' && $meta === '') {
                        continue;
                    }

                    $rows[] = [
                        'objetivo_id' => $objetivo->id,
                        'orden' => 0,
                        'indicador' => $indicador !== '' ? $indicador : null,
                        'um' => $um !== '' ? $um : null,
                        'meta' => $meta !== '' ? $meta : null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if ($rows !== []) {
                    DB::table('objetivo_indicadores')->insert($rows);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('objetivo_indicadores');

        Schema::table('objetivos', function (Blueprint $table): void {
            $table->dropColumn('tipo');
        });
    }
};
