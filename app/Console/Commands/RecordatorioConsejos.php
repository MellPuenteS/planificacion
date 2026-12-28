<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PlanItem;
use Carbon\Carbon;

class RecordatorioConsejos extends Command
{
    protected $signature = 'consejos:recordar';
    protected $description = 'Envía notificaciones 3 días antes de Consejos de Entidad y 1 hora antes de Extraordinarios';

    public function handle()
    {
        $this->enviarRecordatoriosEntidad();
        $this->enviarRecordatoriosExtraordinarios();
    }

    private function enviarRecordatoriosEntidad()
    {
        // Buscamos items de tipo "Consejo de Dirección de la Entidad" que ocurran en 3 días
        $fechaObjetivo = Carbon::now()->addDays(3)->toDateString();

        $items = PlanItem::where('descripcion', 'like', '%Consejo de Dirección de la Entidad%')
            ->whereDate('fecha', $fechaObjetivo)
            ->with('planMes.planTrabajo.usuario')
            ->get();

        foreach ($items as $item) {
            $user = $item->planMes?->planTrabajo?->usuario;
            if ($user) {
                $user->notify(new \App\Notifications\ConsejoEntidadRecordatorio($item));
            }
        }

        $this->info("Recordatorios de Entidad enviados: " . $items->count());
    }

    private function enviarRecordatoriosExtraordinarios()
    {
        // Buscamos items de tipo "Consejo Extraordinario" que ocurran en 1 hora
        $ahora = Carbon::now();
        $enUnaHora = Carbon::now()->addHour();

        $items = PlanItem::where('descripcion', 'like', '%Consejo de Dirección Extraordinario%')
            ->whereDate('fecha', $ahora->toDateString())
            ->whereTime('hora_inicio', '>=', $ahora->toTimeString())
            ->whereTime('hora_inicio', '<=', $enUnaHora->toTimeString())
            ->with('planMes.planTrabajo.usuario')
            ->get();

        foreach ($items as $item) {
            $user = $item->planMes?->planTrabajo?->usuario;
            if ($user) {
                $user->notify(new \App\Notifications\ConsejoExtraordinarioRecordatorio($item));
            }
        }

        $this->info("Recordatorios Extraordinarios enviados: " . $items->count());
    }
}