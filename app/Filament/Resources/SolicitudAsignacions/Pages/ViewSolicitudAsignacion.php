<?php

namespace App\Filament\Resources\SolicitudAsignacions\Pages;

use App\Filament\Resources\SolicitudAsignacions\SolicitudAsignacionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSolicitudAsignacion extends ViewRecord
{
    protected static string $resource = SolicitudAsignacionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
