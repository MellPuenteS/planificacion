<?php

namespace App\Filament\Widgets;

use App\Models\ConsejoDireccion;
use Filament\Widgets\ChartWidget;

class ConsejosChart extends ChartWidget
{
    protected ?string $heading = 'Consejos con temas';
    
    protected ?string $maxHeight = '250px';

    // 🔑 Esto evita que el widget se registre automáticamente en el Dashboard
    protected static bool $isDiscovered = false;

    protected function getData(): array
    {
        $conTemas = ConsejoDireccion::has('planTemas')->count();
        $sinTemas = ConsejoDireccion::doesntHave('planTemas')->count();

        return [
            'datasets' => [
                [
                    'label' => 'Consejos',
                    'data' => [$conTemas, $sinTemas],
                    'backgroundColor' => ['#3b82f6', '#f59e0b'],
                ],
            ],
            'labels' => ['Con temas', 'Sin temas'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}