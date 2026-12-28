<?php

namespace App\Filament\Resources\PlanIndividuals\Pages;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanIndividuals extends ListRecords
{
    protected static string $resource = PlanIndividualResource::class;

    public function getSubheading(): ?string
    {
        return 'Plan individual (Modelo No. 3): tareas principales, calendario semanal y reporte de cumplimiento del mes.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Crear plan individual'),
        ];
    }
}
