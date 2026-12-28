<?php

namespace App\Filament\Widgets;

use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\User;
use App\Services\DashboardMetrics;
use Filament\Widgets\ChartWidget;

class CumplimientoChart extends ChartWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected ?string $heading = 'Cumplimiento del mes';

    protected ?string $maxHeight = '260px';

    protected ?string $emptyStateHeading = 'Sin tareas este mes';

    protected ?string $emptyStateDescription = 'Las tareas del plan del mes aparecerán aquí según su estado.';

    protected static ?int $sort = -16;

    public static function canView(): bool
    {
        return auth()->user() instanceof User;
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    public function getDescription(): ?string
    {
        return PlanMes::nombreMes(now()->month).' de '.now()->year;
    }

    protected function getData(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $estados = app(DashboardMetrics::class)->cumplimientoMes($user);

        $etiquetas = [];
        $valores = [];
        $colores = [];

        $paleta = [
            PlanItem::ESTADO_PENDIENTE => ['Pendientes', '#94a3b8'],
            PlanItem::ESTADO_CUMPLIDA => ['Cumplidas', '#16a34a'],
            PlanItem::ESTADO_INCUMPLIDA => ['Incumplidas', '#f91e18'],
            PlanItem::ESTADO_SUSPENDIDA => ['Suspendidas', '#ffb700'],
            PlanItem::ESTADO_POSPUESTA => ['Pospuestas', '#8b5cf6'],
            PlanItem::ESTADO_CANCELADA => ['Canceladas', '#64748b'],
        ];

        foreach ($paleta as $estado => [$etiqueta, $color]) {
            $total = (int) ($estados[$estado] ?? 0);

            if ($total === 0) {
                continue;
            }

            $etiquetas[] = $etiqueta;
            $valores[] = $total;
            $colores[] = $color;
        }

        if ($valores === []) {
            return [];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Tareas',
                    'data' => $valores,
                    'backgroundColor' => $colores,
                    'borderWidth' => 0,
                ],
            ],
            'labels' => $etiquetas,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '62%',
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => [
                        'usePointStyle' => true,
                        'boxWidth' => 8,
                    ],
                ],
            ],
        ];
    }
}
