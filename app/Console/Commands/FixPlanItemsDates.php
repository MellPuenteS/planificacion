<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use Illuminate\Support\Carbon;

class FixPlanItemsDates extends Command
{
    protected $signature = 'planificacion:fix-dates';
    protected $description = 'Mueve los PlanItems a su PlanMes correcto según su fecha';

    public function handle()
    {
        $this->info('Iniciando reparación de fechas...');
        $items = PlanItem::with('planMes.planTrabajo')->get();
        $movidos = 0;

        foreach ($items as $item) {
            if (!$item->fecha || !$item->planMes || !$item->planMes->planTrabajo) {
                continue;
            }

            $fecha = Carbon::parse($item->fecha);
            $mesCorrecto = $fecha->month;
            $planTrabajoId = $item->planMes->plan_trabajo_id;

            // Si el item ya está en el mes correcto, lo saltamos
            if ((int)$item->planMes->mes === $mesCorrecto) {
                continue;
            }

            // Buscamos o creamos el PlanMes correcto
            $planMesCorrecto = PlanMes::firstOrCreate(
                [
                    'plan_trabajo_id' => $planTrabajoId,
                    'mes' => $mesCorrecto,
                ],
                [
                    'tipo' => $item->planMes->tipo,
                    'estado' => 'borrador',
                ]
            );

            // Movemos el item
            $item->update(['plan_mes_id' => $planMesCorrecto->id]);
            $movidos++;
        }

        // Opcional: Eliminar PlanMeses que quedaron vacíos (para no dejar basura)
        $mesesVacios = PlanMes::doesntHave('items')->get();
        $eliminados = 0;
        foreach ($mesesVacios as $vacio) {
            // Solo borramos si no tiene objetivos (para no perder data)
            if ($vacio->objetivos()->count() === 0) {
                $vacio->delete();
                $eliminados++;
            }
        }

        $this->info("¡Reparación completada! Se movieron {$movidos} ítems y se eliminaron {$eliminados} meses vacíos.");
    }
}