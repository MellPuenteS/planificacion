<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\CalendarioSemanal;
use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Filament\Resources\PlanTrabajos\PlanTrabajoResource;
use App\Filament\Resources\Puntualizacions\PuntualizacionResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

class DashboardHero extends Widget
{
    protected static ?bool $isLazyLoaded = false;

    protected string $view = 'filament.widgets.dashboard-hero';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -20;

    public static function canView(): bool
    {
        return auth()->user() instanceof User;
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $hora = (int) now()->format('G');

        $saludo = match (true) {
            $hora < 12 => 'Buenos días',
            $hora < 18 => 'Buenas tardes',
            default => 'Buenas noches',
        };

        $nombre = $user instanceof User
            ? str((string) $user->name)->before(' ')->toString()
            : 'compañero';

        return [
            'saludo' => $saludo,
            'nombre' => $nombre !== '' ? $nombre : 'compañero',
            'fecha' => ucfirst(CarbonImmutable::now()->translatedFormat('l, d \d\e F \d\e Y')),
            'acciones' => $this->acciones(),
        ];
    }

    /**
     * @return list<array{label: string, url: string, icon: Heroicon}>
     */
    private function acciones(): array
    {
        $acciones = [];

        if (auth()->user()?->hasRole('especialista') && PlanIndividualResource::canCreate()) {
            $acciones[] = [
                'label' => 'Crear plan individual',
                'url' => PlanIndividualResource::getUrl('create'),
                'icon' => Heroicon::OutlinedPlus,
            ];
        } elseif (PlanTrabajoResource::canCreate()) {
            $acciones[] = [
                'label' => 'Nuevo plan',
                'url' => PlanTrabajoResource::getUrl('create'),
                'icon' => Heroicon::OutlinedPlus,
            ];
        }

        if (PuntualizacionResource::canCreate()) {
            $acciones[] = [
                'label' => 'Puntualizar el mes',
                'url' => PuntualizacionResource::getUrl('create'),
                'icon' => Heroicon::OutlinedAdjustmentsHorizontal,
            ];
        }

        if (PlanMensualResource::canCreate()) {
            $acciones[] = [
                'label' => 'Plan del mes',
                'url' => PlanMensualResource::getUrl('create'),
                'icon' => Heroicon::OutlinedCalendarDateRange,
            ];
        }

        if (CalendarioSemanal::canAccess()) {
            $acciones[] = [
                'label' => 'Calendario semanal',
                'url' => CalendarioSemanal::getUrl(),
                'icon' => Heroicon::OutlinedCalendarDays,
            ];
        }

        return $acciones;
    }
}
