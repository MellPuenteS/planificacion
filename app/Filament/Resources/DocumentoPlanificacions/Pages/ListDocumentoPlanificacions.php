<?php

namespace App\Filament\Resources\DocumentoPlanificacions\Pages;

use App\Filament\Resources\DocumentoPlanificacions\DocumentoPlanificacionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDocumentoPlanificacions extends ListRecords
{
    protected static string $resource = DocumentoPlanificacionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
