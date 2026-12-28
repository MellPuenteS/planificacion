<?php

namespace App\Filament\Resources\ConsejoDireccions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConsejoDireccionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('fecha_hora')
                    ->label('Fecha y Hora')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->weight('bold')
                    ->color('primary'),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ordinario' => 'success',
                        'extraordinario' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'programado' => 'info',
                        'realizado' => 'success',
                        'cancelado' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('lugar')
                    ->label('Lugar')
                    ->limit(30)
                    ->icon('heroicon-o-map-pin')
                    ->iconColor('gray'),

                TextColumn::make('plan_temas_count')
                    ->counts('planTemas')
                    ->label('Temas')
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),

                // 🔑 NUEVA COLUMNA: Acuerdos a tratar en este consejo
                TextColumn::make('acuerdos_a_tratar')
    ->label('Acuerdos')
    ->state(function (\App\Models\ConsejoDireccion $record): int {
        static $cache = [];
        $key = $record->id;
        if (!isset($cache[$key])) {
            $cache[$key] = \App\Models\Acuerdo::where('consejo_chequeo_id', $record->id)
                ->whereIn('estado', config('planificacion.estados_vivos'))
                ->whereDoesntHave('chequeos', fn ($q) => $q->where('consejo_direccion_id', $record->id))
                ->count();
        }
        return $cache[$key];
    })
    ->badge()
    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray')
    ->alignCenter()
    ->sortable(false),
            ])
            ->defaultSort('fecha_hora')
            ->filters([]) // 🔑 SIN FILTROS
            ->recordActions([
                ViewAction::make()
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->tooltip('Ver detalles'),
                EditAction::make()
                    ->icon('heroicon-o-pencil-square')
                    ->color('primary')
                    ->tooltip('Editar consejo'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Eliminar seleccionados')
                        ->icon('heroicon-o-trash')
                        ->color('danger'),
                ]),
            ])
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10);
    }
}