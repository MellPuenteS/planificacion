<?php

namespace App\Filament\Resources\PlanIndividuals\Pages;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\Pages\ViewPlanMensual;
use App\Models\PlanMes;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;

class ViewPlanIndividual extends ViewPlanMensual
{
    protected static string $resource = PlanIndividualResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (PlanMes $record): bool => static::canManagePersonally($record)
                    && PlanIndividualResource::canEdit($record)),
            Action::make('exportPdf')
                ->label('Exportar PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (PlanMes $record): string => route('plan-mensual.pdf', $record))
                ->openUrlInNewTab()
                ->visible(fn (PlanMes $record): bool => static::canManagePersonally($record)),
            Action::make('reporte')
                ->label('Reporte de cumplimiento')
                ->icon(Heroicon::OutlinedDocumentChartBar)
                ->color('gray')
                ->url(fn (PlanMes $record): string => static::getResource()::getUrl('reporte', ['record' => $record]))
                ->visible(fn (PlanMes $record): bool => static::canManagePersonally($record)),
            Action::make('calendario')
                ->label('Calendario del mes')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->url(fn (PlanMes $record): string => static::getResource()::getUrl('calendario', ['record' => $record]))
                ->visible(fn (PlanMes $record): bool => static::canManagePersonally($record)),
        ];
    }

    private static function canManagePersonally(PlanMes $record): bool
    {
        return PlanIndividualResource::canManagePlanPersonally($record);
    }
}
