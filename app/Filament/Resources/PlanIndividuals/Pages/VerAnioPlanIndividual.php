<?php

namespace App\Filament\Resources\PlanIndividuals\Pages;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Models\PlanMes;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;

class VerAnioPlanIndividual extends Page
{
    protected static string $resource = PlanIndividualResource::class;

    protected string $view = 'filament.resources.plan-individuals.pages.ver-anio';

    #[Locked]
    public User $especialista;

    #[Locked]
    public int $anio;

    public static function canAccess(array $parameters = []): bool
    {
        $user = auth()->user();

        return PlanIndividualResource::canAccess()
            && (($user?->hasRole('administrador') ?? false)
                || (($user?->hasRole('especialista') ?? false)
                    && (! isset($parameters['usuario'])
                        || (string) $parameters['usuario'] === (string) $user->getKey())));
    }

    public function mount(int|string $usuario, int|string $anio): void
    {
        abort_unless(static::canAccess(['usuario' => $usuario]), 403);

        $this->especialista = PlanIndividualResource::especialistasQuery()->findOrFail($usuario);
        $this->anio = (int) $anio;
    }

    public function getTitle(): string
    {
        return 'Planes de '.$this->especialista->name.' · '.$this->anio;
    }

    public function getSubheading(): ?string
    {
        return 'Planes individuales realizados en cada mes del año seleccionado.';
    }

    /**
     * @var Collection<int, PlanMes>|null
     */
    protected ?Collection $planesCache = null;

    /**
     * @return Collection<int, PlanMes>
     */
    public function getPlanes(): Collection
    {
        return $this->planesCache ??= PlanIndividualResource::planesIndividualesDe($this->especialista, $this->anio)->get();
    }

    /**
     * Totales que alimentan el encabezado de la página.
     *
     * @return array{planes: int, actividades: int, tareas: int, reportados: int}
     */
    public function getResumen(): array
    {
        $planes = $this->getPlanes();

        return [
            'planes' => $planes->count(),
            'actividades' => (int) $planes->sum('items_count'),
            'tareas' => (int) $planes->sum(fn (PlanMes $plan): int => count($plan->tareasPrincipales())),
            'reportados' => $planes->whereNotNull('reportado_en')->count(),
        ];
    }

    protected function getHeaderActions(): array
    {
        if (! PlanIndividualResource::canCreatePlanFor($this->especialista)) {
            return [];
        }

        return [
            Action::make('crearPlan')
                ->label('Crear plan individual')
                ->icon(Heroicon::OutlinedPlus)
                ->action(function (): void {
                    $plan = PlanIndividualResource::planAnualIndividualDe(
                        $this->especialista,
                        $this->anio,
                    );

                    $this->redirect(PlanIndividualResource::getUrl('create', [
                        'plan_trabajo_id' => $plan->id,
                    ]));
                }),
        ];
    }
}
