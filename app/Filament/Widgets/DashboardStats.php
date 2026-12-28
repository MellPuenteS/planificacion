<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\DashboardMetrics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStats extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -19;

    protected int|array|null $columns = 4;

    public static function canView(): bool
    {
        return auth()->user() instanceof User;
    }

    protected function getStats(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $resumen = app(DashboardMetrics::class)->resumen($user);

        $colorCumplimiento = match (true) {
            $resumen['planificadas'] === 0 => 'gray',
            $resumen['porcentaje'] >= 80 => 'success',
            $resumen['porcentaje'] >= 50 => 'warning',
            default => 'danger',
        };

        return [
            Stat::make('Planes de trabajo', $resumen['planes'])
                ->description('Visibles para tu usuario')
                ->descriptionIcon(Heroicon::OutlinedBriefcase)
                ->icon(Heroicon::OutlinedBriefcase)
                ->color('primary'),
            Stat::make('Actividades', $resumen['actividades'])
                ->description('Planificadas en el año')
                ->descriptionIcon(Heroicon::OutlinedClipboardDocumentList)
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->color('info'),
            Stat::make('Tareas del mes', $resumen['tareas_mes'])
                ->description($resumen['nuevas'].' nueva(s) fuera del plan')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('success'),
            Stat::make('Cumplimiento del mes', $resumen['porcentaje'].' %')
                ->description($resumen['cumplidas'].' de '.$resumen['planificadas'].' tareas cumplidas')
                ->descriptionIcon(Heroicon::OutlinedChartPie)
                ->icon(Heroicon::OutlinedChartPie)
                ->color($colorCumplimiento),
        ];
    }
}
