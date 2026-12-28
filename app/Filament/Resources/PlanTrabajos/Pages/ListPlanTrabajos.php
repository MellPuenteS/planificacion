<?php

namespace App\Filament\Resources\PlanTrabajos\Pages;

use App\Filament\Resources\PlanTrabajos\PlanTrabajoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanTrabajos extends ListRecords
{
    protected static string $resource = PlanTrabajoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
