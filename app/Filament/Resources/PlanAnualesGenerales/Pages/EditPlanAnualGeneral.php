<?php

namespace App\Filament\Resources\PlanAnualesGenerales\Pages;

use App\Filament\Resources\PlanAnualesGenerales\PlanAnualGeneralResource;
use App\Models\PlanTrabajo;
use App\Services\EnsurePlanEstructura;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanAnualGeneral extends EditRecord
{
    protected static string $resource = PlanAnualGeneralResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->getRecord() instanceof PlanTrabajo) {
            app(EnsurePlanEstructura::class)->ensure($this->getRecord());
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        return array_merge($data, [
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'anio' => $record->anio,
            'mes' => null,
            'area_id' => null,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('consultaExcel')
                ->label('Consultar Excel')
                ->icon('heroicon-o-table-cells')
                ->url(fn (): string => ConsultaExcelPlan::getUrl([
                    'record' => $this->getRecord(),
                ])),
            Action::make('exportPdf')
                ->label('Exportar PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('plan-anual-general.pdf', $this->getRecord()))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
