<?php

namespace App\Filament\Resources\PlanAnualesGenerales\Pages;

use App\Filament\Resources\PlanAnualesGenerales\PlanAnualGeneralResource;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\EnsurePlanEstructura;
use App\Services\ImportSelectedExcelRows;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Validation\ValidationException;

class ConsultaExcelPlan extends Page
{
    use InteractsWithRecord;

    public const MAX_MB = 150;

    public const IDLE_MINUTES = 15;

    protected static string $resource = PlanAnualGeneralResource::class;

    protected static ?string $title = 'Consulta de Excel';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.consulta-excel';

    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof PlanTrabajo && filled($record)) {
            $record = PlanAnualGeneralResource::getEloquentQuery()->find($record);
        }

        return $record instanceof PlanTrabajo
            && PlanAnualGeneralResource::canEdit($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(PlanAnualGeneralResource::canEdit($this->getRecord()), 403);

        app(EnsurePlanEstructura::class)->ensure($this->getRecord());
    }

    /**
     * @return list<array{id: int, parentId: int|null, level: string, name: string, badge: string|null}>
     */
    public function getStructureForBrowser(): array
    {
        $plan = $this->getRecord();
        $badges = $plan->actividades()
            ->whereNotNull('distintivo')
            ->pluck('distintivo', 'estructura_nodo_id');

        return EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->orderBy('orden')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'nivel', 'nombre'])
            ->map(fn (EstructuraPlanAnualNodo $node): array => [
                'id' => (int) $node->id,
                'parentId' => $node->parent_id !== null ? (int) $node->parent_id : null,
                'level' => $node->nivel,
                'name' => $node->nombre,
                'badge' => $badges->get($node->id),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{copiadas?: int, revisadas?: int, omitidas?: int, error?: string}
     */
    public function importSelectedRows(array $payload, ImportSelectedExcelRows $importer): array
    {
        $actor = auth()->user();

        abort_unless($actor instanceof User, 403);

        try {
            return $importer->import($this->getRecord(), $actor, $payload);
        } catch (ValidationException $exception) {
            return [
                'error' => (string) collect($exception->errors())->flatten()->first(),
            ];
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToPlan')
                ->label('Volver al Plan Anual RHD')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => PlanAnualGeneralResource::getUrl('edit', [
                    'record' => $this->getRecord(),
                ])),
        ];
    }
}
