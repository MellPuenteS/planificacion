<?php

namespace App\Filament\Resources\PlanAnualesGenerales\Pages;

use App\Filament\Resources\PlanAnualesGenerales\PlanAnualGeneralResource;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\EnsurePlanEstructura;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePlanAnualGeneral extends CreateRecord
{
    protected static string $resource = PlanAnualGeneralResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        abort_unless($user instanceof User && $user->hasRole('administrador'), 403);

        if (PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->where('anio', $data['anio'])
            ->exists()) {
            throw ValidationException::withMessages([
                'data.anio' => 'Ya existe un Plan Anual RHD para ese año.',
            ]);
        }

        return array_merge($data, [
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'mes' => null,
            'area_id' => null,
            'usuario_id' => $user->id,
        ]);
    }

    protected function afterCreate(): void
    {
        if ($this->record instanceof PlanTrabajo) {
            app(EnsurePlanEstructura::class)->ensure($this->record);
        }
    }
}
