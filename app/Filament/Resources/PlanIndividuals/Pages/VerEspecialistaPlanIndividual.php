<?php

namespace App\Filament\Resources\PlanIndividuals\Pages;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;

class VerEspecialistaPlanIndividual extends Page
{
    protected static string $resource = PlanIndividualResource::class;

    protected string $view = 'filament.resources.plan-individuals.pages.ver-especialista';

    #[Locked]
    public User $especialista;

    public static function canAccess(array $parameters = []): bool
    {
        $user = auth()->user();

        return PlanIndividualResource::canAccess()
            && (($user?->hasRole('administrador') ?? false)
                || (($user?->hasRole('especialista') ?? false)
                    && (! isset($parameters['usuario'])
                        || (string) $parameters['usuario'] === (string) $user->getKey())));
    }

    public function mount(int|string $usuario): void
    {
        abort_unless(static::canAccess(['usuario' => $usuario]), 403);

        $this->especialista = PlanIndividualResource::especialistasQuery()->findOrFail($usuario);
    }

    public function getTitle(): string
    {
        return 'Planes de '.$this->especialista->name;
    }

    public function getSubheading(): ?string
    {
        return 'Seleccione un año para ver los planes individuales de sus meses.';
    }

    /**
     * @var list<array{anio: int, planes: int, meses: int}>|null
     */
    protected ?array $aniosCache = null;

    /**
     * @return list<array{anio: int, planes: int, meses: int}>
     */
    public function getAnios(): array
    {
        return $this->aniosCache ??= PlanIndividualResource::aniosDeEspecialista($this->especialista);
    }

    /**
     * Totales que alimentan el encabezado de la página.
     *
     * @return array{anios: int, planes: int, meses: int}
     */
    public function getTotales(): array
    {
        $anios = $this->getAnios();

        return [
            'anios' => count($anios),
            'planes' => array_sum(array_column($anios, 'planes')),
            'meses' => array_sum(array_column($anios, 'meses')),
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
                        (int) now()->year,
                    );

                    $this->redirect(PlanIndividualResource::getUrl('create', [
                        'plan_trabajo_id' => $plan->id,
                    ]));
                }),
        ];
    }
}
