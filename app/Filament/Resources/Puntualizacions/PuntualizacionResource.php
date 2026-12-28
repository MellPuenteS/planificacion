<?php

namespace App\Filament\Resources\Puntualizacions;

use App\Filament\Resources\Puntualizacions\Pages\CreatePuntualizacion;
use App\Filament\Resources\Puntualizacions\Pages\EditPuntualizacion;
use App\Filament\Resources\Puntualizacions\Pages\ListPuntualizaciones;
use App\Filament\Resources\Puntualizacions\RelationManagers\PuntualizacionItemsRelationManager;
use App\Filament\Resources\Puntualizacions\Schemas\PuntualizacionForm;
use App\Filament\Resources\Puntualizacions\Tables\PuntualizacionesTable;
use App\Models\Puntualizacion;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PuntualizacionResource extends Resource
{
    protected static ?string $model = Puntualizacion::class;

    protected static ?string $slug = 'puntualizaciones';

    protected static ?string $navigationLabel = 'Puntualización mensual';

    protected static ?string $modelLabel = 'puntualización';

    protected static ?string $pluralModelLabel = 'puntualizaciones';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Mensual';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->can('view_any_plan_trabajo')
            && $user->hasAnyRole(['administrador', 'director']);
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

        return $record instanceof Puntualizacion
            && $user instanceof User
            && $user->can('update_plan_trabajo')
            && static::getEloquentQuery()->whereKey($record->getKey())->exists()
            && $user->hasAnyRole(['administrador', 'director']);
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof Puntualizacion
            && (auth()->user()?->hasRole('administrador') ?? false);
    }

    public static function canView(Model $record): bool
    {
        return static::getEloquentQuery()->whereKey($record->getKey())->exists();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        return $user instanceof User
            ? $query
                ->with(['area', 'planTrabajo'])
                ->withCount([
                    'items',
                    'items as modificadas_count' => fn (Builder $items): Builder => $items->where('modificacion', 'M'),
                    'items as pospuestas_count' => fn (Builder $items): Builder => $items->where('modificacion', 'P'),
                    'items as eliminadas_count' => fn (Builder $items): Builder => $items->where('modificacion', 'E'),
                    'items as nuevas_count' => fn (Builder $items): Builder => $items->where('modificacion', 'NT'),
                ])
                ->visibleTo($user)
            : $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return PuntualizacionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PuntualizacionesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PuntualizacionItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPuntualizaciones::route('/'),
            'create' => CreatePuntualizacion::route('/create'),
            'edit' => EditPuntualizacion::route('/{record}/edit'),
        ];
    }
}
