<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\DashboardMetrics;
use Filament\Widgets\ChartWidget;

class PlanesPorTipoChart extends ChartWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected ?string $heading = 'Planes por tipo';

    protected ?string $maxHeight = '260px';

    protected ?string $emptyStateHeading = 'Sin planes registrados';

    protected ?string $emptyStateDescription = 'Crea un plan de trabajo para ver su distribución por tipo.';

    protected static ?int $sort = -17;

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
        return 'Distribución de los planes visibles';
    }

    protected function getData(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $datos = app(DashboardMetrics::class)->planesPorTipo($user);

        if (array_sum($datos) === 0) {
            return [];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Planes',
                    'data' => array_values($datos),
                    'backgroundColor' => ['#006233', '#0ea5e9', '#f91e18', '#8b5cf6', '#64748b'],
                    'borderWidth' => 0,
                ],
            ],
            'labels' => array_keys($datos),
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
