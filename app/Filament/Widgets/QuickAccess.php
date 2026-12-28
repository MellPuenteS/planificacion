<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\CalendarioSemanal;
use App\Filament\Resources\Actividads\ActividadResource;
use App\Filament\Resources\Acuerdos\AcuerdoResource;
use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\ConsejoDireccions\ConsejoDireccionResource;
use App\Filament\Resources\DocumentoPlanificacions\DocumentoPlanificacionResource;
use App\Filament\Resources\PlanAnualesGenerales\PlanAnualGeneralResource;
use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Filament\Resources\PlanTrabajos\PlanTrabajoResource;
use App\Filament\Resources\Puntualizacions\PuntualizacionResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

class QuickAccess extends Widget
{
    protected static ?bool $isLazyLoaded = false;

    protected string $view = 'filament.widgets.quick-access';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 5;

    public static function canView(): bool
    {
        return auth()->user() instanceof User;
    }

    protected function getViewData(): array
    {
        $items = $this->items();

        return [
            'items' => array_values(array_filter(
                $items,
                fn (array $item): bool => $item['visible'],
            )),
        ];
    }

    /**
     * @return list<array{
     *     label: string,
     *     description: string,
     *     url: string,
     *     icon: Heroicon,
     *     color: string,
     *     visible: bool
     * }>
     */
    private function items(): array
    {
        return [
            [
                'label' => 'Planes de trabajo',
                'description' => 'Planes generales, de área e individuales.',
                'url' => PlanTrabajoResource::getUrl('index'),
                'icon' => Heroicon::OutlinedBriefcase,
                'color' => '#006233',
                'visible' => PlanTrabajoResource::canAccess(),
            ],
            [
                'label' => 'Plan Anual RHD',
                'description' => 'Objetivos, indicadores y actividades del año.',
                'url' => PlanAnualGeneralResource::getUrl('index'),
                'icon' => Heroicon::OutlinedChartBar,
                'color' => '#0ea5e9',
                'visible' => PlanAnualGeneralResource::canAccess(),
            ],
            [
                'label' => 'Actividades',
                'description' => 'Todas las actividades planificadas.',
                'url' => ActividadResource::getUrl('index'),
                'icon' => Heroicon::OutlinedClipboardDocumentList,
                'color' => '#3b82f6',
                'visible' => ActividadResource::canAccess(),
            ],
            [
                'label' => 'Puntualización mensual',
                'description' => 'Ajusta el plan anual al mes que se ejecuta.',
                'url' => PuntualizacionResource::getUrl('index'),
                'icon' => Heroicon::OutlinedAdjustmentsHorizontal,
                'color' => '#8b5cf6',
                'visible' => PuntualizacionResource::canAccess(),
            ],
            [
                'label' => PlanIndividualResource::getNavigationLabel(),
                'description' => 'Modelo No. 3: tareas, calendario y reporte.',
                'url' => PlanIndividualResource::getNavigationUrl(),
                'icon' => Heroicon::OutlinedUser,
                'color' => '#10b981',
                'visible' => PlanIndividualResource::canAccess(),
            ],
            [
                'label' => 'Planes mensuales',
                'description' => 'Modelo No. 2 del director, con su reporte.',
                'url' => PlanMensualResource::getUrl('index'),
                'icon' => Heroicon::OutlinedCalendarDateRange,
                'color' => '#f59e0b',
                'visible' => PlanMensualResource::canAccess(),
            ],
            [
                'label' => 'Calendario semanal',
                'description' => 'Vista de lunes a domingo con las actividades.',
                'url' => CalendarioSemanal::getUrl(),
                'icon' => Heroicon::OutlinedCalendarDays,
                'color' => '#1d4ed8',
                'visible' => CalendarioSemanal::canAccess(),
            ],
            [
                'label' => 'Acuerdos',
                'description' => 'Seguimiento de los acuerdos de dirección.',
                'url' => AcuerdoResource::getUrl('index'),
                'icon' => Heroicon::OutlinedClipboardDocumentCheck,
                'color' => '#ef4444',
                'visible' => AcuerdoResource::canAccess(),
            ],
            [
                'label' => 'Consejos de dirección',
                'description' => 'Convocatorias, temas y acuerdos.',
                'url' => ConsejoDireccionResource::getUrl('index'),
                'icon' => Heroicon::OutlinedUserGroup,
                'color' => '#6366f1',
                'visible' => ConsejoDireccionResource::canAccess(),
            ],
            [
                'label' => 'Documentos fuente',
                'description' => 'Documentos para elaborar el Plan Anual.',
                'url' => DocumentoPlanificacionResource::getUrl('index'),
                'icon' => Heroicon::OutlinedDocumentText,
                'color' => '#64748b',
                'visible' => DocumentoPlanificacionResource::canAccess(),
            ],
            [
                'label' => 'Usuarios',
                'description' => 'Cuentas, roles y áreas del sistema.',
                'url' => UserResource::getUrl('index'),
                'icon' => Heroicon::OutlinedUsers,
                'color' => '#ec4899',
                'visible' => UserResource::canAccess(),
            ],
            [
                'label' => 'Áreas',
                'description' => 'Estructura organizacional de la entidad.',
                'url' => AreaResource::getUrl('index'),
                'icon' => Heroicon::OutlinedBuildingOffice2,
                'color' => '#0891b2',
                'visible' => AreaResource::canAccess(),
            ],
        ];
    }
}
