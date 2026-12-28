<?php

namespace App\Filament\Resources\PlanMensuals;

use App\Filament\Resources\PlanMensuals\Pages\CalendarioPlanMensual;
use App\Filament\Resources\PlanMensuals\Pages\CreatePlanMensual;
use App\Filament\Resources\PlanMensuals\Pages\EditPlanMensual;
use App\Filament\Resources\PlanMensuals\Pages\ListPlanMensuals;
use App\Filament\Resources\PlanMensuals\Pages\ReportePlanMensual;
use App\Filament\Resources\PlanMensuals\Pages\TarjetasPlanMensual;
use App\Filament\Resources\PlanMensuals\Pages\ViewPlanMensual;
use App\Filament\Resources\PlanMensuals\Schemas\PlanMensualForm;
use App\Filament\Resources\PlanMensuals\Schemas\PlanMensualInfolist;
use App\Filament\Resources\PlanMensuals\Tables\PlanMensualsTable;
use App\Models\PlanMes;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PlanMensualResource extends Resource
{
    protected static ?string $model = PlanMes::class;

    protected static ?string $slug = 'planes-mensuales';

    protected static ?string $navigationLabel = 'Planes mensuales';

    protected static ?string $modelLabel = 'plan mensual';

    protected static ?string $pluralModelLabel = 'planes mensuales';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDateRange;

    /**
     * Tipo de plan mensual que lista este recurso. El plan individual tiene
     * su propio recurso y su propia estructura (Modelo No. 3).
     */
    protected static string $tipoPlan = PlanMes::TIPO_MENSUAL;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Mensual';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return ($user?->can('view_any_plan_trabajo') ?? false)
            && ($user->hasAnyRole(['administrador', 'director']) ?? false);
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->can('create_plan_trabajo')
            && $user->hasAnyRole(['administrador', 'director']);
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        return $record instanceof PlanMes
            && $user instanceof User
            && $user->can('update_plan_trabajo')
            && static::getEloquentQuery()->whereKey($record->getKey())->exists()
            && PlanMensualForm::puedeGestionar($user, $record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof PlanMes
            && (auth()->user()?->hasRole('administrador') ?? false);
    }

    public static function canView(Model $record): bool
    {
        // La visibilidad no depende del tipo: un plan individual se abre
        // desde la sección individual aunque el registro sea el mismo modelo.
        return static::queryVisibleToUser()->whereKey($record->getKey())->exists();
    }

    public static function getEloquentQuery(): Builder
    {
        return static::queryVisibleToUser()->where('tipo', static::$tipoPlan);
    }

    /**
     * Consulta base de planes mensuales e individuales visible para el
     * usuario, sin filtrar todavía por modelo (No. 2 o No. 3).
     */
    protected static function queryVisibleToUser(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->with(['planTrabajo.usuario', 'planTrabajo.area', 'objetivos'])
            ->withCount(['items', 'objetivos'])
            ->whereHas(
                'planTrabajo',
                fn (Builder $planQuery): Builder => $planQuery->visibleTo($user),
            );
    }

    public static function form(Schema $schema): Schema
    {
        return PlanMensualForm::configure($schema, PlanMes::TIPO_MENSUAL);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PlanMensualInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanMensualsTable::configure($table, static::class);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanMensuals::route('/'),
            'create' => CreatePlanMensual::route('/create'),
            'tarjetas' => TarjetasPlanMensual::route('/tarjetas'),
            'view' => ViewPlanMensual::route('/{record}'),
            'edit' => EditPlanMensual::route('/{record}/edit'),
            'calendario' => CalendarioPlanMensual::route('/{record}/calendario'),
            'reporte' => ReportePlanMensual::route('/{record}/reporte'),
        ];
    }
}
