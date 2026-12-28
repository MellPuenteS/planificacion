<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlanItem;
use App\Models\Actividad;
use Illuminate\Support\Carbon;

class SyncActividadesFromPlanItems extends Command
{
    protected $signature = 'planificacion:sync-actividades';
    protected $description = 'Sincroniza los PlanItems con la tabla de Actividades del plan anual';

    public function handle()
    {
        $this->info('Sincronizando...');
        $items = PlanItem::with('planMes.planTrabajo')->get();
        $contador = 0;

        foreach ($items as $item) {
            // Si el item ya tiene una ocurrencia vinculada, no lo duplicamos
            if ($item->actividad_ocurrencia_id) {
                continue;
            }

            $planTrabajo = $item->planMes?->planTrabajo;
            if (!$planTrabajo) continue;

            // Crear la Actividad en el plan anual
            $actividad = Actividad::create([
                'plan_trabajo_id' => $planTrabajo->id,
                'descripcion'     => $item->descripcion,
                'fecha_inicio'    => $item->fecha,
                'hora'            => $item->hora_inicio,
                'lugar'           => $item->lugar,
                'estado'          => $item->estado,
                'responsable_id'  => $planTrabajo->usuario_id, // Asignamos al especialista
            ]);

            // Vincular el PlanItem con la Actividad recién creada (si tienes el campo, si no, no pasa nada)
            // $item->update(['actividad_id' => $actividad->id]); 
            
            $contador++;
        }

        $this->info("¡Sincronización completada! Se crearon {$contador} Actividades en los planes anuales.");
    }
}