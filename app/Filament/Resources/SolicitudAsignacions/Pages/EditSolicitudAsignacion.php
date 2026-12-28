<?php

namespace App\Filament\Resources\SolicitudAsignacions\Pages;

use App\Filament\Resources\SolicitudAsignacions\SolicitudAsignacionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSolicitudAsignacion extends EditRecord
{
    protected static string $resource = SolicitudAsignacionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
