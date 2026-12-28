<?php

namespace App\Observers;

use App\Models\Acuerdo;
use App\Models\ConsejoDireccion;
use App\Services\AcuerdoService;

class ConsejoDireccionObserver
{
    public function created(ConsejoDireccion $consejo): void
    {
        $this->recalcularAcuerdos($consejo);
    }

    public function updated(ConsejoDireccion $consejo): void
    {
        $this->recalcularAcuerdos($consejo);
    }

    public function deleted(ConsejoDireccion $consejo): void
    {
        $this->recalcularAcuerdos($consejo);
    }

    private function recalcularAcuerdos(?ConsejoDireccion $consejo = null): void
    {
        $service = app(AcuerdoService::class);
        $estadosVivos = config('planificacion.estados_vivos', ['pendiente', 'en_proceso', 'no_cumplido', 'permanente']);

        $query = Acuerdo::whereIn('estado', $estadosVivos)
            ->where(function ($q) use ($consejo) {
                $q->whereNull('consejo_chequeo_id');
                if ($consejo) {
                    $q->orWhere('consejo_chequeo_id', $consejo->id);
                }
            });

        $acuerdos = $query->get();

        foreach ($acuerdos as $acuerdo) {
            $service->asignarConsejoDeChequeo($acuerdo);
        }
    }
}