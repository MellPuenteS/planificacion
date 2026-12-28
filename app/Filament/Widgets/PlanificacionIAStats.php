<?php

namespace App\Filament\Widgets;

use App\Models\ActividadCandidata;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlanificacionIAStats extends StatsOverviewWidget
{
    protected static ?int $sort = 90;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('administrador') ?? false;
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Actividades detectadas', ActividadCandidata::query()->count()),
            Stat::make(
                'Pendientes de revisión',
                ActividadCandidata::query()->where('estado', ActividadCandidata::ESTADO_PENDIENTE)->count(),
            )->color('warning'),
            Stat::make(
                'Aprobadas',
                ActividadCandidata::query()->where('estado', ActividadCandidata::ESTADO_APROBADA)->count(),
            )->color('success'),
            Stat::make(
                'Rechazadas o excluidas',
                ActividadCandidata::query()
                    ->whereIn('estado', [
                        ActividadCandidata::ESTADO_RECHAZADA,
                        ActividadCandidata::ESTADO_EXCLUIDA,
                    ])
                    ->count(),
            )->color('danger'),
        ];
    }
}
