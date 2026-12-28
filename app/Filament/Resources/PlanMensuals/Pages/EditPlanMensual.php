<?php

namespace App\Filament\Resources\PlanMensuals\Pages;

use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Filament\Resources\PlanMensuals\RelationManagers\PlanItemsRelationManager;
use App\Filament\Resources\PlanMensuals\Schemas\PlanMensualForm;
use App\Models\PlanMes;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPlanMensual extends EditRecord
{
    protected static string $resource = PlanMensualResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();
        $record = $this->getRecord();

        abort_unless($user instanceof User && $record instanceof PlanMes, 403);
        abort_unless(PlanMensualForm::puedeGestionar($user, $record), 403);

        $data['plan_trabajo_id'] = $record->plan_trabajo_id;
        $data['mes'] = $record->mes;
        $data['tipo'] = $record->tipo;
        $data['anio'] = filled($data['anio'] ?? null)
            ? (int) $data['anio']
            : (int) ($record->anio ?? $record->planTrabajo?->anio ?? now()->year);
        $data['reportado_en'] = filled($data['valoracion_cualitativa'] ?? null)
            ? ($record->reportado_en ?? now())
            : null;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reporte')
                ->label('Reporte de cumplimiento')
                ->icon(Heroicon::OutlinedDocumentChartBar)
                ->color('gray')
                ->url(fn (PlanMes $record): string => static::getResource()::getUrl('reporte', ['record' => $record])),
            Action::make('calendario')
                ->label('Calendario del mes')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->url(fn (PlanMes $record): string => static::getResource()::getUrl('calendario', ['record' => $record])),
            DeleteAction::make()
                ->visible(fn (): bool => auth()->user()?->hasRole('administrador') ?? false),
        ];
    }

    public function getRelationManagers(): array
    {
        return [
            PlanItemsRelationManager::class,
        ];
    }
}
