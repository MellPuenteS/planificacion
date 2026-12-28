<?php

namespace App\Filament\Resources\PlanMensuals\Pages;

use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Models\PlanMes;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

class ReportePlanMensual extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PlanMensualResource::class;

    protected string $view = 'filament.resources.plan-mensuals.reporte';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string|Htmlable
    {
        $plan = $this->getRecord();

        return $plan instanceof PlanMes && $plan->esIndividual()
            ? 'Informe resumen del cumplimiento'
            : 'Informe de cumplimiento del plan mensual';
    }

    public function getSubheading(): ?string
    {
        $plan = $this->getRecord();

        if (! $plan instanceof PlanMes) {
            return null;
        }

        return $plan->etiquetaTipo().' · '.PlanMes::nombreMes($plan->mes).' de '.($plan->planTrabajo?->anio ?? now()->year);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editar')
                ->label('Editar informe')
                ->icon('heroicon-o-pencil-square')
                ->visible(fn (): bool => static::getResource()::canEdit($this->getRecord()))
                ->url(fn (): string => static::getResource()::getUrl('edit', ['record' => $this->getRecord()])),
            Action::make('pdf')
                ->label('Exportar reporte PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('reporte-cumplimiento.pdf', $this->getRecord()))
                ->openUrlInNewTab(),
            Action::make('volver')
                ->label('Volver al plan')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => static::getResource()::getUrl('view', ['record' => $this->getRecord()])),
        ];
    }
}
