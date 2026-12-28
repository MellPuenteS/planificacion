<?php

namespace App\Filament\Resources\PlanIndividuals\Pages;

use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Models\Area;
use App\Models\User;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;

class ListEspecialistasPlanIndividual extends Page
{
    protected static string $resource = PlanIndividualResource::class;

    protected string $view = 'filament.resources.plan-individuals.pages.list-especialistas';

    #[Url(as: 'area', except: '')]
    public ?string $areaId = null;

    public static function canAccess(array $parameters = []): bool
    {
        return PlanIndividualResource::canAccess()
            && (auth()->user()?->hasRole('administrador') ?? false);
    }

    public function getTitle(): string
    {
        return 'Planificación individual por especialista';
    }

    public function getSubheading(): ?string
    {
        return 'Seleccione un especialista para ver sus años y los planes individuales de cada mes.';
    }

    /**
     * @return list<array{usuario: User, planes: int, anios: list<int>}>
     */
    public function getEspecialistas(): array
    {
        return PlanIndividualResource::resumenEspecialistas($this->areaId);
    }

    /**
     * @return Collection<int, Area>
     */
    public function getAreas(): Collection
    {
        return PlanIndividualResource::areasConEspecialistas();
    }

    /**
     * Totales que alimentan el encabezado de la página.
     *
     * @return array{especialistas: int, planes: int, anios: int, con_planes: int}
     */
    public function getTotales(): array
    {
        $especialistas = collect($this->getEspecialistas());

        return [
            'especialistas' => $especialistas->count(),
            'planes' => (int) $especialistas->sum('planes'),
            'anios' => $especialistas->flatMap(fn (array $item): array => $item['anios'])->unique()->count(),
            'con_planes' => $especialistas->where('planes', '>', 0)->count(),
        ];
    }
}
