<?php

namespace App\Filament\Resources\ActividadCandidatas\Pages;

use App\Filament\Resources\ActividadCandidatas\ActividadCandidataResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditActividadCandidata extends EditRecord
{
    protected static string $resource = ActividadCandidataResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
