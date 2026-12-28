<?php

namespace App\Filament\Resources\PlanAnualesGenerales\Pages;

use App\Filament\Resources\PlanAnualesGenerales\PlanAnualGeneralResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanAnualesGenerales extends ListRecords
{
    protected static string $resource = PlanAnualGeneralResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Crear Plan Anual RHD'),
        ];
    }
}
