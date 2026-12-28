<?php

namespace App\Filament\Resources\PlanMensuals\Pages;

use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use Filament\Resources\Pages\Page;

class TarjetasPlanMensual extends Page
{
    protected static string $resource = PlanMensualResource::class;

    protected string $view = 'filament.resources.plan-mensuals.pages.tarjetas-plan-mensual';

    public function getTitle(): string
    {
        return 'Planes mensuales';
    }
}
