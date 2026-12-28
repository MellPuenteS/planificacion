<?php

namespace App\Filament\Resources\PlanIndividuals\Pages;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\Pages\CreatePlanMensual;

class CreatePlanIndividual extends CreatePlanMensual
{
    protected static string $resource = PlanIndividualResource::class;
}
