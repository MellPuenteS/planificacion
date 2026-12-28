<?php

namespace App\Filament\Resources\ActividadCandidatas\Schemas;

use App\Models\Chumano\Area;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ActividadCandidataForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('objetivo')
                    ->label('Objetivo')
                    ->rows(3),
                Textarea::make('actividad')
                    ->label('Actividad o tarea')
                    ->required()
                    ->rows(4),
                TextInput::make('responsable')
                    ->label('Responsable detectado')
                    ->maxLength(255),
                Select::make('responsable_id')
                    ->label('Asignar a una persona del sistema')
                    ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload(),
                Select::make('area_id')
                    ->label('Área asociada')
                    ->options(fn (): array => Area::options())
                    ->searchable(),
                TextInput::make('departamento')
                    ->label('Departamento detectado')
                    ->maxLength(255),
                Select::make('categoria')
                    ->label('Categoría')
                    ->options([
                        'activity' => 'Actividad',
                        'task' => 'Tarea',
                        'chapter' => 'Capítulo',
                        'group' => 'Grupo',
                        'note' => 'Nota informativa',
                    ])
                    ->required(),
                Toggle::make('es_estrategica')
                    ->label('Es estratégica'),
                TextInput::make('periodo')
                    ->label('Período (AAAA-MM)')
                    ->maxLength(7),
                DatePicker::make('fecha_inicio')
                    ->label('Fecha de inicio'),
                DatePicker::make('fecha_fin')
                    ->label('Fecha de fin'),
                TextInput::make('indicador')
                    ->label('Indicador')
                    ->maxLength(255),
                Textarea::make('recursos')
                    ->label('Recursos')
                    ->rows(3),
                Textarea::make('observaciones')
                    ->label('Observaciones')
                    ->rows(3),
                Textarea::make('texto_fuente')
                    ->label('Fragmento fuente para validar')
                    ->disabled()
                    ->dehydrated(false)
                    ->rows(4),
                Textarea::make('motivo_exclusion')
                    ->label('Regla de exclusión aplicada')
                    ->disabled()
                    ->dehydrated(false)
                    ->rows(2),
            ]);
    }
}
