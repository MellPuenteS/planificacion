<?php

namespace App\Filament\Resources\Objetivos\Schemas;

use App\Models\Objetivo;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ObjetivoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('plan_trabajo_id')
                    ->label('Plan de trabajo')
                    ->relationship('planTrabajo', 'tipo')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('tipo')
                    ->label('Tipo')
                    ->options([
                        Objetivo::TIPO_OBJETIVO => 'Objetivo',
                        Objetivo::TIPO_TAREA => 'Tarea',
                    ])
                    ->default(Objetivo::TIPO_OBJETIVO)
                    ->required()
                    ->live(),
                Textarea::make('descripcion')
                    ->label(fn (Get $get): string => $get('tipo') === Objetivo::TIPO_TAREA ? 'Tarea' : 'Objetivo')
                    ->rows(4)
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('lineamiento')
                    ->label('Lineamiento')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('indicadores')
                    ->label('Indicadores del objetivo')
                    ->relationship()
                    ->visible(fn (Get $get): bool => $get('tipo') !== Objetivo::TIPO_TAREA)
                    ->schema([
                        TextInput::make('indicador')
                            ->label('Indicador')
                            ->required(),
                        TextInput::make('um')
                            ->label('Unidad de medida'),
                        TextInput::make('meta')
                            ->label('Meta'),
                    ])
                    ->columns(3)
                    ->defaultItems(1)
                    ->addActionLabel('Agregar indicador')
                    ->columnSpanFull(),
                Select::make('responsable_id')
                    ->label('Responsable')
                    ->relationship('responsable', 'name')
                    ->searchable()
                    ->preload(),
            ]);
    }
}
