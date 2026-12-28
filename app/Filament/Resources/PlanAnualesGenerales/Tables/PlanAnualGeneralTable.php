<?php

namespace App\Filament\Resources\PlanAnualesGenerales\Tables;

use App\Models\PlanTrabajo;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlanAnualGeneralTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('anio')
                    ->label('Año')
                    ->sortable(),
                TextColumn::make('objetivos_count')
                    ->label('Objetivos')
                    ->numeric(),
                TextColumn::make('tareas_count')
                    ->label('Tareas')
                    ->numeric(),
                TextColumn::make('actividades_count')
                    ->label('Actividades')
                    ->numeric(),
                TextColumn::make('usuario.name')
                    ->label('Creado por')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Fecha de creación')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('anio', 'desc')
            ->emptyStateHeading('Aún no hay Planes Anuales RHD')
            ->recordActions([
                Action::make('exportPdf')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->tooltip('Exportar a PDF')
                    ->iconButton()
                    ->color('gray')
                    ->visible(fn (PlanTrabajo $record): bool => $record->tipo === PlanTrabajo::TIPO_GENERAL)
                    ->url(fn (PlanTrabajo $record): string => route('plan-anual-general.pdf', $record))
                    ->openUrlInNewTab(),
                EditAction::make()
                    ->tooltip('Editar Plan Anual RHD')
                    ->iconButton(),
            ])
            ->recordActionsColumnLabel('Acciones');
    }
}
