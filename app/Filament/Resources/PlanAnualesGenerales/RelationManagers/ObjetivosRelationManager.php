<?php

namespace App\Filament\Resources\PlanAnualesGenerales\RelationManagers;

use App\Models\Objetivo;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ObjetivosRelationManager extends RelationManager
{
    protected static string $relationship = 'objetivos';

    protected static ?string $title = 'Objetivos y tareas principales';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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
                    ->required()
                    ->rows(3)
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
                    ->helperText('Cada indicador tiene su propia unidad de medida y su meta. Puedes agregar tantos como necesite el objetivo.')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('descripcion')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('indicadores'))
            ->defaultSort('orden')
            ->groups([
                Group::make('tipo')
                    ->label('Tipo')
                    ->getTitleFromRecordUsing(fn (?string $state): string => $state === Objetivo::TIPO_TAREA
                        ? 'Tareas'
                        : 'Objetivos')
                    ->titlePrefixedWithLabel(false)
                    ->collapsible(),
            ])
            ->defaultGroup('tipo')
            ->columns([
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === Objetivo::TIPO_TAREA
                        ? 'Tarea'
                        : 'Objetivo')
                    ->color(fn (?string $state): string => $state === Objetivo::TIPO_TAREA
                        ? 'info'
                        : 'success'),
                TextColumn::make('descripcion')
                    ->label('Objetivo / Tarea')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('lineamiento')
                    ->label('Lineamiento')
                    ->placeholder('—')
                    ->wrap(),
                TextColumn::make('indicadores_resumen')
                    ->label('Indicadores (UM · meta)')
                    ->state(fn (Objetivo $record): string => $record->indicadores
                        ->map(fn ($indicador): string => trim(
                            collect([
                                $indicador->indicador,
                                $indicador->um ? "({$indicador->um})" : null,
                                $indicador->meta ? "Meta: {$indicador->meta}" : null,
                            ])->filter()->implode(' ')
                        ))
                        ->filter()
                        ->implode(' · '))
                    ->placeholder('—')
                    ->wrap(),
                TextColumn::make('actividades_count')
                    ->counts('actividades')
                    ->label('Actividades'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make()
                        ->visible(fn (Objetivo $record): bool => ! $record->actividades()->exists()),
                ])
                    ->label('Acciones')
                    ->icon('heroicon-o-ellipsis-vertical')
                    ->color('gray'),
            ]);
    }
}
