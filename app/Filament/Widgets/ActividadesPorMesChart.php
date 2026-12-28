<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\DashboardMetrics;
use Filament\Widgets\ChartWidget;

class ActividadesPorMesChart extends ChartWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected ?string $heading = 'Actividades por mes';

    protected ?string $maxHeight = '280px';

    protected ?string $emptyStateHeading = 'Todavía no hay actividades con fecha';

    protected ?string $emptyStateDescription = 'Cuando registres actividades u ocurrencias verás aquí su distribución mensual.';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -18;

    public static function canView(): bool
    {
        return auth()->user() instanceof User;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    public function getDescription(): ?string
    {
        return 'Año '.now()->year.' · ocurrencias y fechas de inicio del plan';
    }

    protected function getData(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $valores = app(DashboardMetrics::class)->actividadesPorMes($user, (int) now()->year);

        if (array_sum($valores) === 0) {
            return [];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Actividades',
                    'data' => array_values($valores),
                    'backgroundColor' => '#0b8a4b',
                    'borderRadius' => 6,
                    'maxBarThickness' => 46,
                ],
            ],
            'labels' => ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ];
    }
}
