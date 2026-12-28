<?php

namespace App\Filament\Resources\SolicitudAsignacions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SolicitudAsignacionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('actividad_origen_id')
                    ->relationship('actividadOrigen', 'id')
                    ->required(),
                Select::make('asignador_id')
                    ->relationship('asignador', 'name')
                    ->required(),
                Select::make('destinatario_id')
                    ->relationship('destinatario', 'name')
                    ->required(),
                TextInput::make('estado')
                    ->required()
                    ->default('pendiente'),
                Textarea::make('motivo_rechazo')
                    ->columnSpanFull(),
                TextInput::make('solicitud_anterior_id')
                    ->numeric(),
                DateTimePicker::make('aceptada_en'),
                DateTimePicker::make('rechazada_en'),
                Textarea::make('nota_reasignacion')
                    ->columnSpanFull(),
            ]);
    }
}
