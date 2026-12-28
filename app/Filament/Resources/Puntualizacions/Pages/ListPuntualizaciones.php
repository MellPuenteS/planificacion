<?php

namespace App\Filament\Resources\Puntualizacions\Pages;

use App\Filament\Resources\Puntualizacions\PuntualizacionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPuntualizaciones extends ListRecords
{
    protected static string $resource = PuntualizacionResource::class;

    public function getSubheading(): ?string
    {
        return 'Propuesta de actividades que se puntualizan para el mes: se compara lo planificado en el PAA con la fecha, hora, lugar, dirigente y participantes definitivos.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nueva puntualización'),
        ];
    }
}
