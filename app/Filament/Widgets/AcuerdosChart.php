<?php

namespace App\Filament\Widgets;

use App\Models\Acuerdo;
use Filament\Widgets\ChartWidget;

class AcuerdosChart extends ChartWidget
{
    protected ?string $heading = 'Acuerdos por estado';
    
    protected ?string $maxHeight = '250px';

    // 🔑 Esto evita que el widget se registre automáticamente en el Dashboard
    protected static bool $isDiscovered = false;

    protected function getData(): array
    {
        $pendientes = Acuerdo::whereIn('estado', ['pendiente', 'en_proceso'])->count();
        $cumplidos = Acuerdo::where('estado', 'cumplido')->count();

        return [
            'datasets' => [
                [
                    'label' => 'Acuerdos',
                    'data' => [$cumplidos, $pendientes],
                    'backgroundColor' => ['#10b981', '#ef4444'],
                ],
            ],
            'labels' => ['Cumplidos', 'Pendientes'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}