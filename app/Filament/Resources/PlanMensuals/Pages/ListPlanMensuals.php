<?php

namespace App\Filament\Resources\PlanMensuals\Pages;

use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanMensuals extends ListRecords
{
    protected static string $resource = PlanMensualResource::class;

    public function getSubheading(): ?string
    {
        return 'Plan de trabajo mensual (Modelo No. 2): tareas principales, actividades del área e informe de cumplimiento.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Crear plan del mes'),
        ];
    }
}
