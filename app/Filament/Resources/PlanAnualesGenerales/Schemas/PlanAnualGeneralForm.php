<?php

namespace App\Filament\Resources\PlanAnualesGenerales\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PlanAnualGeneralForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('anio')
                    ->label('Año')
                    ->numeric()
                    ->minValue(2020)
                    ->maxValue(2100)
                    ->default(fn (): int => now()->year)
                    ->required()
                    ->helperText('El año no se cambia al editar para conservar el historial.')
                    ->disabledOn('edit'),
                Select::make('estado')
                    ->options([
                        'borrador' => 'Borrador',
                        'activo' => 'Activo',
                        'cumplido' => 'Cumplido',
                        'pendiente' => 'Pendiente',
                        'vencido' => 'Vencido',
                    ])
                    ->default('borrador')
                    ->required(),
            ]);
    }
}
