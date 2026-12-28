<?php

namespace App\Filament\Resources\Puntualizacions\Pages;

use App\Filament\Resources\Puntualizacions\PuntualizacionResource;
use App\Filament\Resources\Puntualizacions\Schemas\PuntualizacionForm;
use App\Models\Puntualizacion;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePuntualizacion extends CreateRecord
{
    protected static string $resource = PuntualizacionResource::class;

    public function mount(): void
    {
        parent::mount();

        $user = auth()->user();

        if ($user instanceof User) {
            $this->form->fill(PuntualizacionForm::valoresIniciales($user));
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        if ($user->hasRole('director')) {
            abort_if($user->area_id === null, 403);
            $data['area_id'] = $user->area_id;
        }

        $existe = Puntualizacion::query()
            ->where('anio', $data['anio'] ?? null)
            ->where('mes', $data['mes'] ?? null)
            ->where('area_id', $data['area_id'] ?? null)
            ->where('plan_trabajo_id', $data['plan_trabajo_id'] ?? null)
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'data.mes' => 'Ya existe una puntualización para ese período y área.',
            ]);
        }

        $data['elaborado_por'] = filled($data['elaborado_por'] ?? null)
            ? $data['elaborado_por']
            : $user->name;
        $data['elaborado_por_cargo'] = filled($data['elaborado_por_cargo'] ?? null)
            ? $data['elaborado_por_cargo']
            : $user->cargo?->name;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return PuntualizacionResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
