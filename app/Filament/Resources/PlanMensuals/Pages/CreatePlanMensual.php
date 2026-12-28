<?php

namespace App\Filament\Resources\PlanMensuals\Pages;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Filament\Resources\PlanMensuals\Schemas\PlanMensualForm;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePlanMensual extends CreateRecord
{
    protected static string $resource = PlanMensualResource::class;

    public function mount(): void
    {
        parent::mount();

        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        $planId = request()->query('plan_trabajo_id');

        $tipoPorDefecto = static::getResource() === PlanIndividualResource::class
            ? PlanMes::TIPO_INDIVIDUAL
            : PlanMes::TIPO_MENSUAL;

        $planQuery = PlanTrabajo::query()->visibleTo($user);

        if ($tipoPorDefecto === PlanMes::TIPO_INDIVIDUAL) {
            $planQuery
                ->where('tipo', PlanTrabajo::TIPO_INDIVIDUAL)
                ->where('usuario_id', $user->getKey());
        } elseif ($user->hasRole('director')) {
            $planQuery->where('tipo', PlanTrabajo::TIPO_AREA);
        }

        $plan = filled($planId)
            ? $planQuery->with(['area', 'usuario'])->find($planId)
            : null;

        $this->form->fill([
            'plan_trabajo_id' => $plan?->id,
            'mes' => (int) ($plan?->mes ?: now()->month),
            'anio' => $plan?->anio ?? (int) now()->year,
            'entidad' => $plan?->area?->name ?? $user->area?->name,
            'elaborado_por' => $user->name,
            'elaborado_por_cargo' => $user->cargo?->name,
            'estado' => PlanMes::ESTADO_BORRADOR,
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $tipoPorDefecto = static::getResource() === PlanIndividualResource::class
            ? PlanMes::TIPO_INDIVIDUAL
            : PlanMes::TIPO_MENSUAL;

        $plan = PlanMensualForm::resolverPlanTrabajo($user, $data, $tipoPorDefecto);

        $tipo = PlanMensualForm::resolverTipo($plan, $user, $tipoPorDefecto);

        $existe = PlanMes::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('mes', $data['mes'] ?? null)
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'data.mes' => 'Ya existe un plan para ese mes en el plan de trabajo seleccionado.',
            ]);
        }

        $data['plan_trabajo_id'] = $plan->id;
        $data['tipo'] = $tipo;
        $data['entidad'] = filled($data['entidad'] ?? null)
            ? $data['entidad']
            : $plan->area?->name;
        $data['elaborado_por'] = filled($data['elaborado_por'] ?? null)
            ? $data['elaborado_por']
            : $user->name;
        $data['elaborado_por_cargo'] = filled($data['elaborado_por_cargo'] ?? null)
            ? $data['elaborado_por_cargo']
            : $user->cargo?->name;
        $data['anio'] = filled($data['anio'] ?? null)
            ? (int) $data['anio']
            : (int) $plan->anio;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        $record = $this->getRecord();

        $resource = $record instanceof PlanMes && $record->esIndividual()
            ? PlanIndividualResource::class
            : PlanMensualResource::class;

        return $resource::getUrl('view', ['record' => $record]);
    }
}
