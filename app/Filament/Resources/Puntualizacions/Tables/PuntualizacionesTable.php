<?php

namespace App\Filament\Resources\Puntualizacions\Tables;

use App\Models\PlanMes;
use App\Models\Puntualizacion;
use App\Services\GeneratePuntualizacion;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PuntualizacionesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('mes')
                    ->label('Período')
                    ->formatStateUsing(fn (int|string $state, Puntualizacion $record): string => $record->etiquetaPeriodo())
                    ->sortable(),
                TextColumn::make('anio')
                    ->label('Año')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('area.name')
                    ->label('Área')
                    ->placeholder('Todas')
                    ->searchable(),
                TextColumn::make('planTrabajo.anio')
                    ->label('PAA')
                    ->formatStateUsing(fn (mixed $state): string => filled($state) ? 'PAA '.$state : 'Sin PAA')
                    ->placeholder('Sin PAA'),
                TextColumn::make('items_count')
                    ->label('Actividades')
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('modificadas_count')
                    ->label('M')
                    ->tooltip('Modificadas')
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('pospuestas_count')
                    ->label('P')
                    ->tooltip('Pospuestas')
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('eliminadas_count')
                    ->label('E')
                    ->tooltip('Eliminadas')
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('nuevas_count')
                    ->label('NT')
                    ->tooltip('Nuevas tareas')
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => $state === Puntualizacion::ESTADO_CERRADA ? 'success' : 'gray'),
                TextColumn::make('elaborado_por')
                    ->label('Presenta')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('anio', 'desc')
            ->filters([
                SelectFilter::make('anio')
                    ->label('Año')
                    ->options(fn (): array => Puntualizacion::query()
                        ->select('anio')
                        ->distinct()
                        ->orderByDesc('anio')
                        ->pluck('anio', 'anio')
                        ->all()),
                SelectFilter::make('mes')
                    ->label('Mes')
                    ->options(PlanMes::MESES),
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        Puntualizacion::ESTADO_BORRADOR => 'Borrador',
                        Puntualizacion::ESTADO_CERRADA => 'Cerrada',
                    ]),
                SelectFilter::make('area_id')
                    ->label('Área')
                    ->relationship('area', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('generar')
                    ->label('Generar desde el PAA')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Generar propuesta desde el PAA')
                    ->modalDescription('Se agregarán las actividades del Plan Anual de Actividades que caen en el mes. Las que ya existen no se duplican.')
                    ->action(function (Puntualizacion $record): void {
                        $creadas = app(GeneratePuntualizacion::class)->generar($record);

                        Notification::make()
                            ->title($creadas > 0
                                ? "Se agregaron {$creadas} actividades al modelo de puntualización."
                                : 'No se encontraron actividades nuevas para ese mes.')
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->label('Abrir'),
            ]);
    }
}
