<?php

namespace App\Filament\Resources\PlanTrabajos\Pages;

use App\Filament\Resources\PlanTrabajos\PlanTrabajoResource;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanTrabajo extends EditRecord
{
    protected static string $resource = PlanTrabajoResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        if ($user->hasRole('especialista')) {
            abort_if($user->area_id === null, 403);

            $data['area_id'] = $user->area_id;
            $data['usuario_id'] = $user->getKey();
            $data['tipo'] = PlanTrabajo::TIPO_INDIVIDUAL;
            $data['ambito'] = PlanTrabajo::AMBITO_INDIVIDUAL;

            return $data;
        }

        if ($user->hasRole('administrador')) {
            abort_unless(in_array($data['tipo'] ?? null, [
                PlanTrabajo::TIPO_AREA,
                PlanTrabajo::TIPO_INDIVIDUAL,
            ], true), 403);

            return $data;
        }

        abort_if($user->area_id === null, 403);

        $data['area_id'] = $user->area_id;
        $data['usuario_id'] = $user->id;
        $data['tipo'] = $user->hasRole('director')
            ? PlanTrabajo::TIPO_AREA
            : PlanTrabajo::TIPO_INDIVIDUAL;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => auth()->user()?->hasRole('administrador') ?? false),
        ];
    }
}
