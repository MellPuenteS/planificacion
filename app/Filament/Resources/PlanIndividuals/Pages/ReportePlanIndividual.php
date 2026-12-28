<?php

namespace App\Filament\Resources\PlanIndividuals\Pages;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\Pages\ReportePlanMensual;
use App\Models\PlanMes;

class ReportePlanIndividual extends ReportePlanMensual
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
