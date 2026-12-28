<?php

namespace App\Filament\Resources\PlanIndividuals\Pages;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\Pages\CalendarioPlanMensual;
use App\Models\PlanMes;

class CalendarioPlanIndividual extends CalendarioPlanMensual
{
    protected static string $resource = PlanIndividualResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $plan = $this->getRecord();

        abort_unless(
            $plan instanceof PlanMes && PlanIndividualResource::canManagePlanPersonally($plan),
            403,
        );
    }
}
