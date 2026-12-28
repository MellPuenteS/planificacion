<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlanTrabajo;
use App\Models\PlanMes;
use App\Models\PlanItem;
use Illuminate\Support\Carbon;

class BackfillPlanItems extends Command
{
    // El nombre con el que llamaremos al comando
    protected $signature = 'planificacion:backfill-items';
    protected $description = 'Crea los PlanItems faltantes para las actividades asignadas previamente';

    public function handle()
    {
        $this->info('Iniciando Backfill...');

        $planes = PlanTrabajo::where('tipo', 'individual')->with('actividades.ocurrencias')->get();
        $contador = 0;

        foreach ($planes as $plan) {
            foreach ($plan->actividades as $actividad) {
                $fecha = $actividad->fecha_inicio ? Carbon::parse($actividad->fecha_inicio) : now();
                
                $planMes = PlanMes::firstOrCreate(
                    ['plan_trabajo_id' => $plan->id, 'mes' => $fecha->month],
                    ['tipo' => 'individual', 'estado' => 'borrador']
                );

                foreach ($actividad->ocurrencias as $ocurrencia) {
                    $item = PlanItem::firstOrCreate(
                        ['actividad_ocurrencia_id' => $ocurrencia->id],
                        [
                            'plan_mes_id' => $planMes->id,
                            'fecha'       => $ocurrencia->fecha_inicio ?? $fecha,
                            'hora_inicio' => $ocurrencia->hora_inicio,
                            'hora_fin'    => $ocurrencia->hora_fin,
                            'descripcion' => $actividad->descripcion,
                            'lugar'       => $ocurrencia->lugar ?? $actividad->lugar,
                            'estado'      => 'pendiente',
                            'es_titular'  => true,
                        ]
                    );

                    if ($item->wasRecentlyCreated) {
                        $contador++;
                    }
                }
            }
        }

        $this->info("¡Backfill completado! Se crearon {$contador} PlanItems nuevos.");
    }
}