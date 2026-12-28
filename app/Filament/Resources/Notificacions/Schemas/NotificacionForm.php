<?php

namespace App\Filament\Resources\Notificacions\Schemas;

use App\Models\ConsejoDireccion;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NotificacionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('acuerdo_id')
                    ->label('Acuerdo')
                    ->relationship('acuerdo', 'descripcion')
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('consejo_direccion_id')
                    ->label('Consejo')
                    ->options(fn (): array => ConsejoDireccion::query()
                        ->orderByDesc('fecha_hora')
                        ->get()
                        ->mapWithKeys(fn (ConsejoDireccion $consejo): array => [
                            $consejo->id => $consejo->fecha_hora->format('d/m/Y H:i'),
                        ])
                        ->all())
                    ->searchable()
                    ->required(),

                Select::make('usuario_id')
                    ->label('Destinatario')
                    ->relationship('usuario', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                DateTimePicker::make('fecha_envio')
                    ->label('Fecha de envío')
                    ->default(now())
                    ->required(),

                Select::make('canal')
                    ->label('Canal')
                    ->options([
                        'panel' => 'Panel',
                    ])
                    ->default('panel')
                    ->required(),

                Select::make('estado')
                    ->label('Estado')
                    ->options([
                        'pendiente' => 'Pendiente',
                        'enviado' => 'Enviado',
                        'leido' => 'Leído',
                    ])
                    ->default('pendiente')
                    ->required(),

                TextInput::make('tipo_alerta')
                    ->label('Tipo de alerta')
                    ->required()
                    ->maxLength(100),

                Textarea::make('mensaje')
                    ->label('Mensaje')
                    ->rows(4)
                    ->required(),
            ]);
    }
}