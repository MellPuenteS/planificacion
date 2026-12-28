<?php

namespace App\Filament\Resources\PlanAnualesGenerales;

use App\Filament\Resources\PlanAnualesGenerales\Pages\ConsultaExcelPlan;
use App\Filament\Resources\PlanAnualesGenerales\Pages\CreatePlanAnualGeneral;
use App\Filament\Resources\PlanAnualesGenerales\Pages\EditPlanAnualGeneral;
use App\Filament\Resources\PlanAnualesGenerales\Pages\ListPlanAnualesGenerales;
use App\Filament\Resources\PlanAnualesGenerales\RelationManagers\ActividadesRelationManager;
use App\Filament\Resources\PlanAnualesGenerales\RelationManagers\ObjetivosRelationManager;
use App\Filament\Resources\PlanAnualesGenerales\Schemas\PlanAnualGeneralForm;
use App\Filament\Resources\PlanAnualesGenerales\Tables\PlanAnualGeneralTable;
use App\Models\Objetivo;
use App\Models\PlanTrabajo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PlanAnualGeneralResource extends Resource
{
    protected static ?string $model = PlanTrabajo::class;

    protected static ?string $slug = 'planes-anuales-generales';

    protected static ?string $navigationLabel = 'Plan Anual RHD';

    protected static ?string $modelLabel = 'Plan Anual RHD';

    protected static ?string $pluralModelLabel = 'Planes Anuales RHD';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 30;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Plan Anual RHD';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->hasRole('administrador')
            && $user->can('view_any_plan_trabajo');
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user?->hasRole('administrador')
            && $user->can('create_plan_trabajo');
    }

    public static function canEdit(Model $record): bool
    {
        return (auth()->user()?->hasRole('administrador') ?? false)
            && (auth()->user()?->can('update_plan_trabajo') ?? false)
            && $record instanceof PlanTrabajo
            && $record->tipo === PlanTrabajo::TIPO_GENERAL;
    }

    public static function canDelete(Model $record): bool
    {
        return (auth()->user()?->hasRole('administrador') ?? false)
            && (auth()->user()?->can('delete_plan_trabajo') ?? false)
            && $record instanceof PlanTrabajo
            && $record->tipo === PlanTrabajo::TIPO_GENERAL
            && ! $record->actividades()->exists();
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->with('usuario')
            ->withCount([
                'actividades as actividades_count' => fn (Builder $query): Builder => $query
                    ->where(function (Builder $query): void {
                        $query->whereNull('nivel')
                            ->orWhereNotIn('nivel', [
                                'capitulo',
                                'grupo',
                                'subgrupo',
                            ]);
                    }),
                'objetivos as objetivos_count' => fn (Builder $query): Builder => $query->where('tipo', Objetivo::TIPO_OBJETIVO),
                'objetivos as tareas_count' => fn (Builder $query): Builder => $query->where('tipo', Objetivo::TIPO_TAREA),
            ]);

        return $user
            ? $query->visibleTo($user)
            : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return PlanAnualGeneralForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanAnualGeneralTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ObjetivosRelationManager::class,
            ActividadesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanAnualesGenerales::route('/'),
            'create' => CreatePlanAnualGeneral::route('/create'),
            'edit' => EditPlanAnualGeneral::route('/{record}/edit'),
            'consulta-excel' => ConsultaExcelPlan::route('/{record}/consulta-excel'),
        ];
    }
}
