<?php

namespace App\Filament\Resources\PlanTrabajos;

use App\Filament\Resources\PlanTrabajos\Pages\CreatePlanTrabajo;
use App\Filament\Resources\PlanTrabajos\Pages\EditPlanTrabajo;
use App\Filament\Resources\PlanTrabajos\Pages\ListPlanTrabajos;
use App\Filament\Resources\PlanTrabajos\RelationManagers\ActividadesRelationManager;
use App\Filament\Resources\PlanTrabajos\RelationManagers\PlanMesesRelationManager;
use App\Filament\Resources\PlanTrabajos\Schemas\PlanTrabajoForm;
use App\Filament\Resources\PlanTrabajos\Tables\PlanTrabajosTable;
use App\Models\PlanTrabajo;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PlanTrabajoResource extends Resource
{
    protected static ?string $model = PlanTrabajo::class;

    protected static ?string $navigationLabel = 'Planes anuales individuales y de área';

    protected static ?string $modelLabel = 'plan anual individual o de área';

    protected static ?string $pluralModelLabel = 'planes anuales individuales y de área';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Individual';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return ($user?->can('view_any_plan_trabajo') ?? false)
            && (! ($user?->hasRole('especialista') ?? false)
                || ($user?->hasAnyRole(['administrador', 'director']) ?? false));
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        if (! ($user?->can('create_plan_trabajo') ?? false)) {
            return false;
        }

        if ($user?->hasRole('especialista')) {
            return $user->area_id !== null;
        }

        return ($user?->hasRole('administrador') ?? false)
            || (($user?->hasRole('director') ?? false) && $user->area_id !== null);
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        return ($user?->can('update_plan_trabajo') ?? false)
            && static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    public static function canDelete(Model $record): bool
    {
        $user = auth()->user();

        return ($user?->can('delete_plan_trabajo') ?? false)
            && ($user?->hasRole('especialista')
                ? static::getEloquentQuery()->whereKey($record->getKey())->exists()
                : ($user?->hasRole('administrador') ?? false));
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        $query->with(['area', 'usuario']);

        if ($user->hasRole('especialista')) {
            return $query
                ->where('tipo', PlanTrabajo::TIPO_INDIVIDUAL)
                ->where('usuario_id', $user->getKey());
        }

        return $query
            ->where('tipo', '<>', PlanTrabajo::TIPO_GENERAL)
            ->visibleTo($user);
    }

    public static function form(Schema $schema): Schema
    {
        return PlanTrabajoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanTrabajosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ActividadesRelationManager::class,
            PlanMesesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanTrabajos::route('/'),
            'create' => CreatePlanTrabajo::route('/create'),
            'edit' => EditPlanTrabajo::route('/{record}/edit'),
        ];
    }
}
