<?php

namespace App\Filament\Widgets;

use App\Models\Acuerdo;
use App\Models\ConsejoDireccion;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ConsejoStatsOverview extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        $totalConsejos = ConsejoDireccion::count();
        $totalAcuerdos = Acuerdo::count();
        $pendientes = Acuerdo::whereIn('estado', ['pendiente', 'en_proceso'])->count();
        $cumplidos = Acuerdo::where('estado', 'cumplido')->count();

        return [
            Stat::make('Consejos totales', $totalConsejos)
                ->description('Consejos registrados')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('primary'),

            Stat::make('Acuerdos totales', $totalAcuerdos)
                ->description('Acuerdos del consejo')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('warning'),

            Stat::make('Pendientes', $pendientes)
                ->description('Acuerdos sin cumplir')
                ->descriptionIcon('heroicon-m-clock')
                ->color('danger'),

            Stat::make('Cumplidos', $cumplidos)
                ->description('Acuerdos cumplidos')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }
}