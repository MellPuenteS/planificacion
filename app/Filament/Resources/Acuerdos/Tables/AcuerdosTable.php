<?php

namespace App\Filament\Resources\Acuerdos\Tables;

use App\Models\Acuerdo;
use App\Services\AcuerdoService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AcuerdosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('numero')
                    ->label('N°')
                    ->sortable()
                    ->width('60px')
                    ->alignCenter(),

                TextColumn::make('anio')
                    ->label('Año')
                    ->sortable()
                    ->width('70px')
                    ->alignCenter(),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'permanente' => 'primary',
                        'especifico' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('origen')
                    ->label('Origen')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'fijo' => 'primary',
                        'traslado' => 'warning',
                        'consejo' => 'success',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('consejoDireccion.fecha_hora')
                    ->label('Consejo')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('area.name')
                    ->label('Área')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->limit(50)
                    ->searchable(),

                TextColumn::make('responsable.name')
                    ->label('Responsable')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('fecha_cumplimiento')
                    ->label('Vence')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('—'),

                

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pendiente' => 'warning',
                        'en_proceso' => 'info',
                        'no_cumplido' => 'danger',
                        'cumplido' => 'success',
                        'permanente' => 'primary',
                        'trasladado' => 'gray',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('anio')
                    ->label('Año')
                    ->options(fn () => Acuerdo::selectRaw('anio')
                        ->whereNotNull('anio')
                        ->distinct()
                        ->orderByDesc('anio')
                        ->pluck('anio', 'anio')
                        ->toArray()),

                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'pendiente' => 'Pendiente',
                        'en_proceso' => 'En proceso',
                        'no_cumplido' => 'No cumplido',
                        'cumplido' => 'Cumplido',
                        'permanente' => 'Permanente',
                        'trasladado' => 'Trasladado',
                    ]),

                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options([
                        'general' => 'General',
                        'permanente' => 'Permanente',
                        'especifico' => 'Específico',
                    ]),

                SelectFilter::make('origen')
                    ->label('Origen')
                    ->options([
                        'consejo' => 'Consejo',
                        'fijo' => 'Fijo',
                        'traslado' => 'Traslado',
                    ]),
            ])
            ->recordActions([
               
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('anio', 'desc')
            ->defaultSort('numero', 'desc');
    }
}