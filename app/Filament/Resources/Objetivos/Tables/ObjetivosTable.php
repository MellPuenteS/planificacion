<?php

namespace App\Filament\Resources\Objetivos\Tables;

use App\Models\Objetivo;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ObjetivosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('indicadores'))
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
                TextColumn::make('planTrabajo.tipo')
                    ->label('Plan')
                    ->sortable(),
                TextColumn::make('descripcion')
                    ->label('Objetivo / Tarea')
                    ->limit(50)
                    ->searchable(),
                TextColumn::make('lineamiento')
                    ->label('Lineamiento')
                    ->placeholder('—')
                    ->limit(40),
                TextColumn::make('indicadores_resumen')
                    ->label('Indicadores')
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
                TextColumn::make('meta')
                    ->label('Meta antigua')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('responsable.name')
                    ->label('Responsable')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
