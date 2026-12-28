<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\ActividadOcurrencia;
use App\Models\PlanTrabajo;
use App\Models\Puntualizacion;
use App\Models\PuntualizacionItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class GeneratePuntualizacion
{
    /**
     * Copia al modelo de puntualización las actividades del Plan Anual de
     * Actividades que caen en el mes seleccionado. Las filas quedan como
     * "planificadas"; el director solo cambia la modificación y los datos
     * puntualizados cuando la tarea se mueve, pospone, elimina o es nueva.
     */
    public function generar(Puntualizacion $puntualizacion): int
    {
        $plan = $this->planAnual($puntualizacion);

        if (! $plan instanceof PlanTrabajo) {
            return 0;
        }

        $inicio = CarbonImmutable::create($puntualizacion->anio, $puntualizacion->mes, 1)->startOfDay();
        $fin = $inicio->endOfMonth()->startOfDay();

        $actividades = Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->with('ocurrencias')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $creadas = 0;
        $orden = (int) PuntualizacionItem::query()
            ->where('puntualizacion_id', $puntualizacion->id)
            ->max('orden');

        DB::transaction(function () use ($actividades, $puntualizacion, $inicio, $fin, &$creadas, &$orden): void {
            $existentes = PuntualizacionItem::query()
                ->where('puntualizacion_id', $puntualizacion->id)
                ->whereNotNull('actividad_id')
                ->pluck('actividad_id')
                ->all();

            foreach ($actividades as $actividad) {
                if (in_array($actividad->id, $existentes, true)) {
                    continue;
                }

                $ocurrencia = $this->ocurrenciaDelMes($actividad, $inicio, $fin);

                if (! $ocurrencia instanceof ActividadOcurrencia && $actividad->fecha_inicio === null) {
                    continue;
                }

                $fecha = $ocurrencia?->fecha_inicio ?? $actividad->fecha_inicio;

                if ($fecha === null || $fecha->greaterThan($fin)) {
                    continue;
                }

                if ($fecha->lessThan($inicio)) {
                    $fecha = $inicio;
                }

                $orden++;

                PuntualizacionItem::query()->create([
                    'puntualizacion_id' => $puntualizacion->id,
                    'actividad_id' => $actividad->id,
                    'numero' => $actividad->numero_fuente,
                    'capitulo' => $actividad->capitulo,
                    'descripcion' => $actividad->descripcion,
                    'fecha_planificada' => $fecha->toDateString(),
                    'hora_planificada' => $ocurrencia?->hora_inicio ?? $actividad->hora_inicio ?? $actividad->hora,
                    'lugar_planificado' => $ocurrencia?->lugar ?? $actividad->lugar,
                    'dirigente' => $actividad->dirige,
                    'participantes' => $actividad->participantes,
                    'orden' => $orden,
                ]);

                $creadas++;
            }
        });

        return $creadas;
    }

    private function planAnual(Puntualizacion $puntualizacion): ?PlanTrabajo
    {
        if ($puntualizacion->plan_trabajo_id !== null) {
            return $puntualizacion->planTrabajo;
        }

        return PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->where('anio', $puntualizacion->anio)
            ->first();
    }

    private function ocurrenciaDelMes(
        Actividad $actividad,
        CarbonImmutable $inicio,
        CarbonImmutable $fin,
    ): ?ActividadOcurrencia {
        return $actividad->ocurrencias
            ->first(function (ActividadOcurrencia $ocurrencia) use ($inicio, $fin): bool {
                $desde = $ocurrencia->fecha_inicio;
                $hasta = $ocurrencia->fecha_fin ?? $desde;

                return $desde->lessThanOrEqualTo($fin) && $hasta->greaterThanOrEqualTo($inicio);
            });
    }
}
