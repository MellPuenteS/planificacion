<?php

namespace App\Filament\Resources\Actividads\Pages;

use App\Filament\Resources\Actividads\ActividadResource;
use App\Models\Actividad;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditActividad extends EditRecord
{
    protected static string $resource = ActividadResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $activity = $this->getRecord();

        abort_unless($activity instanceof Actividad, 404);

        $plan = PlanTrabajo::query()
            ->visibleTo($user)
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->findOrFail($activity->plan_trabajo_id);

        return [
            ...$data,
            'plan_trabajo_id' => $plan->id,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => auth()->user()?->hasRole('administrador') ?? false),
        ];
    }
}
