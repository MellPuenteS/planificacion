<?php

namespace App\Services\PlanTematico;

use App\Models\ConsejoDireccion;
use App\Models\PlanTema;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GeneradorPlanAnual
{
    /**
     * Genera la preplanificación del año destino a partir del año origen.
     * Regla institucional: los consejos ordinarios se realizan el PRIMER MIÉRCOLES de cada mes.
     */
    public function generar(int $anioOrigen, int $anioDestino): array
    {
        $miercoles = $this->obtenerPrimerosMiercolesDelAnio($anioDestino);

        if (empty($miercoles)) {
            return ['error' => 'No se pudieron calcular los primeros miércoles del año destino.'];
        }

        $sesionesOrigen = ConsejoDireccion::whereYear('fecha_hora', $anioOrigen)
            ->with(['planTemas' => fn($q) => $q->orderBy('orden')])
            ->orderBy('fecha_hora')
            ->get();

        if ($sesionesOrigen->isEmpty()) {
            return ['error' => 'No se encontraron consejos en el año de origen.'];
        }

        // Tomamos los puntos comunes de la primera sesión como referencia
        $primeraSesion = $sesionesOrigen->first();
        $temasComunes = $primeraSesion->planTemas->filter(fn($t) => $t->orden <= 4)->values();

        $consejosCreados = 0;
        $temasAsignados = 0;

        DB::transaction(function () use ($miercoles, $sesionesOrigen, $temasComunes, &$consejosCreados, &$temasAsignados) {
            foreach ($miercoles as $indice => $fecha) {
                if (ConsejoDireccion::whereDate('fecha_hora', $fecha)->exists()) {
                    continue;
                }

                $consejo = ConsejoDireccion::create([
                    'fecha_hora' => $fecha . ' 09:00:00',
                    'tipo' => 'ordinario',
                    'estado' => 'programado',
                    'lugar' => 'Sala de Consejo de Dirección',
                ]);

                // 1. Puntos comunes (orden 1-4): copiar también ponente
                foreach ($temasComunes as $temaComun) {
                    PlanTema::create([
                        'consejo_direccion_id' => $consejo->id,
                        'titulo' => $temaComun->titulo,
                        'orden' => $temaComun->orden,
                        'es_recurrente' => true,
                        'categoria' => 'comun',
                        'area_id' => $temaComun->area_id,
                        'cargo_id' => $temaComun->cargo_id,
                        'ponente_texto' => $temaComun->ponente_texto,
                    ]);
                    $temasAsignados++;
                }

                // 2. Temas específicos de la sesión equivalente
                $sesionOrigen = $sesionesOrigen[$indice % $sesionesOrigen->count()] ?? null;

                if ($sesionOrigen) {
                    $temasEspecificos = $sesionOrigen->planTemas
                        ->filter(fn($t) => $t->orden > 4)
                        ->values();

                    foreach ($temasEspecificos as $tema) {
                        PlanTema::create([
                            'consejo_direccion_id' => $consejo->id,
                            'titulo' => $tema->titulo,
                            'orden' => $tema->orden,
                            'es_recurrente' => $tema->es_recurrente,
                            'categoria' => $tema->categoria,
                            'area_id' => $tema->area_id,
                            'cargo_id' => $tema->cargo_id,
                            'ponente_texto' => $tema->ponente_texto,
                        ]);
                        $temasAsignados++;
                    }
                }

                $consejosCreados++;
            }
        });

        return [
            'success' => true,
            'consejos_creados' => $consejosCreados,
            'temas_asignados' => $temasAsignados,
        ];
    }

    /**
     * Devuelve el primer miércoles de cada mes del año indicado (12 fechas).
     */
    private function obtenerPrimerosMiercolesDelAnio(int $anio): array
    {
        $fechas = [];

        for ($mes = 1; $mes <= 12; $mes++) {
            $fecha = Carbon::create($anio, $mes, 1, 9, 0, 0);
            while ($fecha->dayOfWeek !== Carbon::WEDNESDAY) {
                $fecha->addDay();
            }
            $fechas[] = $fecha->format('Y-m-d');
        }

        return $fechas;
    }
}