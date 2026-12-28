<?php

namespace App\Filament\Resources\Actividads;

use App\Filament\Resources\Actividads\Pages\EditActividad;
use App\Filament\Resources\Actividads\Pages\ListActividads;
use App\Filament\Resources\Actividads\Schemas\ActividadForm;
use App\Filament\Resources\Actividads\Tables\ActividadsTable;
use App\Models\Actividad;
use App\Models\PlanTrabajo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ActividadResource extends Resource
{
    protected static ?string $model = Actividad::class;

    protected static ?string $slug = 'actividades';

    protected static ?string $navigationLabel = 'Actividades';

    protected static ?string $modelLabel = 'actividad';

    protected static ?string $pluralModelLabel = 'actividades';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 50;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Plan Anual RHD';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_any_actividad') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        return ($user?->can('update_actividad') ?? false)
            && static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    public static function canDelete(Model $record): bool
    {
        return (auth()->user()?->can('delete_actividad') ?? false)
            && auth()->user()?->hasRole('administrador');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->whereHas(
                'planTrabajo',
                fn (Builder $planQuery): Builder => $planQuery->where('tipo', PlanTrabajo::TIPO_GENERAL),
            )
            ->with(['planTrabajo', 'objetivo'])
            ->visibleTo($user);
    }

    public static function form(Schema $schema): Schema
    {
        return ActividadForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActividadsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActividads::route('/'),
            'edit' => EditActividad::route('/{record}/edit'),
        ];
    }
}
