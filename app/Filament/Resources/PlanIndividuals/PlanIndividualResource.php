<?php

namespace App\Filament\Resources\PlanIndividuals;

use App\Filament\Resources\PlanIndividuals\Pages\CalendarioPlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\CreatePlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\EditPlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\ListEspecialistasPlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\ListPlanIndividuals;
use App\Filament\Resources\PlanIndividuals\Pages\ReportePlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\VerAnioPlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\VerEspecialistaPlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\ViewPlanIndividual;
use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Filament\Resources\PlanMensuals\Schemas\PlanMensualForm;
use App\Models\Area;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class PlanIndividualResource extends PlanMensualResource
{
    protected static ?string $slug = 'planes-individuales';

    public static function getNavigationLabel(): string
    {
        return auth()->user()?->hasRole('especialista')
            ? 'Mis planes individuales'
            : 'Planes individuales por especialista';
    }

    protected static ?string $modelLabel = 'plan individual';

    protected static ?string $pluralModelLabel = 'planes individuales';

    protected static ?int $navigationSort = 9;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static string $tipoPlan = PlanMes::TIPO_INDIVIDUAL;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Individual';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return ($user?->can('view_any_plan_trabajo') ?? false)
            && ($user->hasAnyRole(['administrador', 'especialista']) ?? false);
    }

    public static function getNavigationUrl(): string
    {
        return auth()->user()?->hasRole('especialista')
            ? static::getUrl('especialista', ['usuario' => auth()->id()])
            : static::getUrl('especialistas');
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->can('create_plan_trabajo')
            && $user->hasRole('especialista');
    }

    public static function canCreatePlanFor(User $especialista): bool
    {
        $user = auth()->user();

        return static::canCreate()
            && $user instanceof User
            && $user->is($especialista);
    }

    public static function canManagePlanPersonally(PlanMes $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->hasRole('especialista')
            && (string) $record->planTrabajo?->usuario_id === (string) $user->getKey();
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        return $record instanceof PlanMes
            && $user instanceof User
            && static::canManagePlanPersonally($record)
            && $user->can('update_plan_trabajo')
            && static::getEloquentQuery()->whereKey($record->getKey())->exists()
            && PlanMensualForm::puedeGestionar($user, $record);
    }

    public static function canDelete(Model $record): bool
    {
        $user = auth()->user();

        return $record instanceof PlanMes
            && $user instanceof User
            && static::canManagePlanPersonally($record)
            && ($user->hasRole('administrador') ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        return PlanMensualForm::configure($schema, PlanMes::TIPO_INDIVIDUAL);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanIndividuals::route('/'),
            'create' => CreatePlanIndividual::route('/create'),
            'especialistas' => ListEspecialistasPlanIndividual::route('/especialistas'),
            'especialista' => VerEspecialistaPlanIndividual::route('/especialistas/{usuario}'),
            'especialista-anio' => VerAnioPlanIndividual::route('/especialistas/{usuario}/{anio}'),
            'view' => ViewPlanIndividual::route('/{record}'),
            'edit' => EditPlanIndividual::route('/{record}/edit'),
            'calendario' => CalendarioPlanIndividual::route('/{record}/calendario'),
            'reporte' => ReportePlanIndividual::route('/{record}/reporte'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = static::queryVisibleToUser()->where('tipo', PlanMes::TIPO_INDIVIDUAL);
        $user = auth()->user();

        if ($user instanceof User && $user->hasRole('especialista')) {
            $query->whereHas(
                'planTrabajo',
                fn (Builder $planQuery): Builder => $planQuery->where('usuario_id', $user->getKey()),
            );
        }

        return $query;
    }

    /**
     * Usuarios con rol especialista que se muestran en el navegador
     * jerárquico de la sección individual.
     */
    public static function especialistasQuery(): Builder
    {
        return User::query()
            ->role('especialista')
            ->with('area')
            ->orderBy('name');
    }

    /**
     * Resumen por especialista: cantidad de planes y años en los que tiene
     * planes individuales.
     *
     * @return list<array{usuario: User, planes: int, anios: list<int>}>
     */
    public static function areasConEspecialistas(): \Illuminate\Database\Eloquent\Collection
    {
        return Area::query()
            ->withCount([
                'usuarios as especialistas_count' => fn (Builder $query): Builder => $query->role('especialista'),
            ])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public static function resumenEspecialistas(?string $areaId = null): array
    {
        $especialistas = static::especialistasQuery()
            ->when(filled($areaId), fn (Builder $query): Builder => $query->where('area_id', $areaId))
            ->get();
        $especialistaIds = $especialistas->modelKeys();

        $planes = $especialistaIds === []
            ? collect()
            : PlanMes::query()
                ->where('tipo', PlanMes::TIPO_INDIVIDUAL)
                ->whereHas('planTrabajo', function (Builder $query) use ($especialistaIds): void {
                    $query->whereIn('usuario_id', $especialistaIds);
                    $viewer = auth()->user();

                    if ($viewer instanceof User) {
                        $query->visibleTo($viewer);
                    }
                })
                ->with('planTrabajo:id,usuario_id,anio')
                ->get(['id', 'plan_trabajo_id', 'tipo', 'anio', 'mes']);

        $porUsuario = $planes->groupBy(
            fn (PlanMes $plan): int => (int) ($plan->planTrabajo?->usuario_id ?? 0),
        );

        return $especialistas
            ->map(function (User $especialista) use ($porUsuario): array {
                $planesEspecialista = $porUsuario->get($especialista->id, collect());

                return [
                    'usuario' => $especialista,
                    'planes' => $planesEspecialista->count(),
                    'anios' => $planesEspecialista
                        ->map(fn (PlanMes $plan): int => $plan->anioReportado())
                        ->unique()
                        ->sortDesc()
                        ->values()
                        ->all(),
                ];
            })
            ->all();
    }

    /**
     * Años con planes individuales de un especialista, de más reciente a
     * más antiguo, junto con el número de planes y de meses cubiertos.
     *
     * @return list<array{anio: int, planes: int, meses: int}>
     */
    public static function aniosDeEspecialista(User $especialista): array
    {
        $viewer = auth()->user();

        return PlanMes::query()
            ->where('tipo', PlanMes::TIPO_INDIVIDUAL)
            ->whereHas('planTrabajo', function (Builder $query) use ($especialista, $viewer): void {
                $query->where('usuario_id', $especialista->id);

                if ($viewer instanceof User) {
                    $query->visibleTo($viewer);
                }
            })
            ->with('planTrabajo:id,usuario_id,anio')
            ->get(['id', 'plan_trabajo_id', 'tipo', 'anio', 'mes'])
            ->groupBy(fn (PlanMes $plan): int => $plan->anioReportado())
            ->map(fn (Collection $planes, int|string $anio): array => [
                'anio' => (int) $anio,
                'planes' => $planes->count(),
                'meses' => $planes->pluck('mes')->unique()->count(),
            ])
            ->sortKeysDesc()
            ->values()
            ->all();
    }

    /**
     * Planes individuales de un especialista en un año concreto.
     */
    public static function planesIndividualesDe(User $especialista, int $anio): Builder
    {
        $viewer = auth()->user();

        return PlanMes::query()
            ->where('tipo', PlanMes::TIPO_INDIVIDUAL)
            ->where(function (Builder $query) use ($anio): void {
                $query->where('anio', $anio)
                    ->orWhere(function (Builder $query) use ($anio): void {
                        $query->whereNull('anio')
                            ->whereHas(
                                'planTrabajo',
                                fn (Builder $planQuery): Builder => $planQuery->where('anio', $anio),
                            );
                    });
            })
            ->whereHas('planTrabajo', function (Builder $query) use ($especialista, $viewer): void {
                $query->where('usuario_id', $especialista->id);

                if ($viewer instanceof User) {
                    $query->visibleTo($viewer);
                }
            })
            ->with(['planTrabajo.usuario', 'planTrabajo.area'])
            ->withCount(['items', 'objetivos'])
            ->orderBy('mes');
    }

    /**
     * Plan anual individual (contenedor, sin mes) del especialista. Si no
     * existe se crea para poder colgar el nuevo plan del mes.
     */
    public static function planAnualIndividualDe(User $especialista, int $anio): PlanTrabajo
    {
        return PlanTrabajo::query()->firstOrCreate(
            [
                'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
                'usuario_id' => $especialista->id,
                'anio' => $anio,
                'mes' => null,
            ],
            [
                'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
                'area_id' => $especialista->area_id,
                'estado' => 'borrador',
            ],
        );
    }
}
