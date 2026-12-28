<?php

namespace App\Filament\Resources\Actividads\Pages;

use App\Filament\Resources\Actividads\ActividadResource;
use App\Models\Objetivo;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateActividad extends CreateRecord
{
    protected static string $resource = ActividadResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $plan = PlanTrabajo::query()
            ->visibleTo($user)
            ->findOrFail($data['plan_trabajo_id']);

        if (filled($data['objetivo_id'] ?? null)) {
            abort_unless(
                Objetivo::query()
                    ->whereKey($data['objetivo_id'])
                    ->where('plan_trabajo_id', $plan->id)
                    ->exists(),
                403,
            );
        }

        return $data;
    }
}
