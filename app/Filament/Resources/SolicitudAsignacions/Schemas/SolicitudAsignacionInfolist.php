<?php

namespace App\Filament\Resources\SolicitudAsignacions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class SolicitudAsignacionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('actividadOrigen.id')
                    ->label('Actividad origen'),
                TextEntry::make('asignador.name')
                    ->label('Asignador'),
                TextEntry::make('destinatario.name')
                    ->label('Destinatario'),
                TextEntry::make('estado'),
                TextEntry::make('motivo_rechazo')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('solicitud_anterior_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('aceptada_en')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('rechazada_en')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('nota_reasignacion')
                    ->placeholder('-')
                    ->columnSpanFull(),
            ]);
    }
}
