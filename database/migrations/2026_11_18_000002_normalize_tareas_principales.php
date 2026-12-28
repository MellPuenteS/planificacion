<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Convierte las tareas principales que se guardaban como texto suelto en
     * elementos con descripción y lineamiento, para que el formulario pueda
     * editarlas con el mismo detalle que el modelo impreso.
     */
    public function up(): void
    {
        DB::table('plan_meses')
            ->select(['id', 'tareas_principales'])
            ->whereNotNull('tareas_principales')
            ->orderBy('id')
            ->chunkById(200, function ($planes): void {
                foreach ($planes as $plan) {
                    $tareas = $plan->tareas_principales;

                    if (is_string($tareas)) {
                        $tareas = json_decode($tareas, true);
                    }

                    if (! is_array($tareas) || $tareas === []) {
                        continue;
                    }

                    $normalizadas = [];

                    foreach ($tareas as $tarea) {
                        if (is_array($tarea)) {
                            $descripcion = trim((string) ($tarea['descripcion'] ?? ''));

                            if ($descripcion === '') {
                                continue;
                            }

                            $normalizadas[] = [
                                'descripcion' => $descripcion,
                                'lineamiento' => filled($tarea['lineamiento'] ?? null)
                                    ? trim((string) $tarea['lineamiento'])
                                    : null,
                            ];

                            continue;
                        }

                        if (! is_string($tarea) || trim($tarea) === '') {
                            continue;
                        }

                        $descripcion = trim($tarea);
                        $lineamiento = null;

                        if (preg_match('/\s*\(\s*lineamiento\s*[:：]\s*(?<lineamiento>.*?)\s*\)\s*$/iu', $descripcion, $matches) === 1
                            || preg_match('/\s+lineamiento\s*[:：]\s*(?<lineamiento>.*)$/iu', $descripcion, $matches) === 1) {
                            $lineamiento = trim((string) $matches['lineamiento'], " \t()");
                            $descripcion = trim((string) preg_replace(
                                '/\s*\(?\s*lineamiento\s*[:：].*$/iu',
                                '',
                                $descripcion,
                            ));
                        }

                        $normalizadas[] = [
                            'descripcion' => $descripcion !== '' ? $descripcion : trim($tarea),
                            'lineamiento' => $lineamiento !== '' ? $lineamiento : null,
                        ];
                    }

                    DB::table('plan_meses')
                        ->where('id', $plan->id)
                        ->update([
                            'tareas_principales' => json_encode(
                                $normalizadas,
                                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                            ),
                        ]);
                }
            });
    }

    public function down(): void
    {
        // La conversión es compatible con ambos formatos; no se revierte.
    }
};
