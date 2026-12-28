<?php

namespace App\Filament\Resources\SolicitudAsignacions\Pages;

use App\Filament\Resources\SolicitudAsignacions\SolicitudAsignacionResource;
use Filament\Resources\Pages\ListRecords;

class ListSolicitudAsignacions extends ListRecords
{
    protected static string $resource = SolicitudAsignacionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    // 🔑 Sobrescribimos la vista para usar nuestro componente
    public function getView(): string
    {
        return 'filament.resources.solicitud-asignacions.pages.list-solicitud-asignacions';
    }
}