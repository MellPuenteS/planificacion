<?php

namespace App\Filament\Resources\PlanMensuals\Pages;

use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Models\PlanMes;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewPlanMensual extends ViewRecord
{
    protected static string $resource = PlanMensualResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (PlanMes $record): bool => auth()->user() instanceof User
                    && static::getResource()::canEdit($record)),
            Action::make('exportPdf')
                ->label('Exportar PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (PlanMes $record): string => route('plan-mensual.pdf', $record))
                ->openUrlInNewTab(),
            Action::make('reporte')
                ->label('Reporte de cumplimiento')
                ->icon(Heroicon::OutlinedDocumentChartBar)
                ->color('gray')
                ->url(fn (PlanMes $record): string => static::getResource()::getUrl('reporte', ['record' => $record])),
            Action::make('calendario')
                ->label('Calendario del mes')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->url(fn (PlanMes $record): string => static::getResource()::getUrl('calendario', ['record' => $record])),
        ];
    }
}
