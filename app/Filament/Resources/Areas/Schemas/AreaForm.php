<?php

namespace App\Filament\Resources\Areas\Schemas;

use App\Models\Area;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AreaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nombre del área')
                    ->required()
                    ->maxLength(255),

                TextInput::make('description')
                    ->label('Descripción')
                    ->maxLength(255),

                Select::make('parent_id')
                    ->label('Área padre')
                    ->options(fn (?Area $record): array => Area::options($record))
                    ->searchable()
                    ->preload()
                    ->placeholder('Ninguna (área principal)'),
            ]);
    }
}
