<?php

namespace App\Filament\Resources\Notificacions;

use App\Filament\Resources\Notificacions\Pages\CreateNotificacion;
use App\Filament\Resources\Notificacions\Pages\EditNotificacion;
use App\Filament\Resources\Notificacions\Pages\ListNotificacions;
use App\Filament\Resources\Notificacions\Schemas\NotificacionForm;
use App\Filament\Resources\Notificacions\Tables\NotificacionsTable;
use App\Models\Notificacion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NotificacionResource extends Resource
{
    protected static ?string $model = Notificacion::class;

    protected static ?string $slug = 'notificaciones';

    protected static ?string $navigationLabel = 'Notificaciones';

    protected static ?string $modelLabel = 'notificación';

    protected static ?string $pluralModelLabel = 'notificaciones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    public static function getNavigationGroup(): ?string
    {
        return 'Consejo de dirección';
    }

    // -----------------------------------------------------------------
    // Autorización
    // -----------------------------------------------------------------

    public static function canAccess(): bool
    {
        return false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        if (! $user instanceof \App\Models\User) {
            return false;
        }

        // Solo administradores con permiso pueden editar el contenido.
        return $user->hasRole('administrador')
            && $user->can('update_notificacion');
    }

    public static function canDelete(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof \App\Models\User
            && $user->hasRole('administrador')
            && $user->can('delete_notificacion');
    }

    /**
     * Cierra la fuga por URL directa: un usuario no-admin no puede abrir
     * una notificación que no le corresponde.
     */
    public static function canView(Model $record): bool
    {
        $user = auth()->user();

        if (! $user instanceof \App\Models\User) {
            return false;
        }

        if ($user->hasRole('administrador')) {
            return true;
        }

        return static::getEloquentQuery()
            ->whereKey($record->getKey())
            ->exists();
    }

    // -----------------------------------------------------------------
    // Query
    // -----------------------------------------------------------------

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        $query = parent::getEloquentQuery()
            ->with(['acuerdo', 'consejoDireccion', 'usuario']);

        return $user instanceof \App\Models\User
            ? $query->visiblePara($user)
            : $query->whereRaw('1 = 0');
    }

    // -----------------------------------------------------------------
    // Schemas / Tabla / Páginas
    // -----------------------------------------------------------------

    public static function form(Schema $schema): Schema
    {
        return NotificacionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NotificacionsTable::configure($table);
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
            'index' => ListNotificacions::route('/'),
            'create' => CreateNotificacion::route('/create'),
            'edit' => EditNotificacion::route('/{record}/edit'),
        ];
    }
}