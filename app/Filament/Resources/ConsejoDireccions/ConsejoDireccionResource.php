<?php

namespace App\Filament\Resources\ConsejoDireccions;

use App\Filament\Resources\ConsejoDireccions\Pages\CreateConsejoDireccion;
use App\Filament\Resources\ConsejoDireccions\Pages\EditConsejoDireccion;
use App\Filament\Resources\ConsejoDireccions\Pages\ListConsejoDireccions;
use App\Filament\Resources\ConsejoDireccions\Pages\ViewConsejoDireccion;
use App\Filament\Resources\ConsejoDireccions\Schemas\ConsejoDireccionForm;
use App\Filament\Resources\ConsejoDireccions\Tables\ConsejoDireccionsTable;
use App\Models\ConsejoDireccion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ConsejoDireccionResource extends Resource
{
    protected static ?string $model = ConsejoDireccion::class;

    protected static ?string $slug = 'consejos-direccion';

    protected static ?string $navigationLabel = 'Consejos de dirección';

    protected static ?string $modelLabel = 'consejo de dirección';

    protected static ?string $pluralModelLabel = 'consejos de dirección';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    public static function getNavigationGroup(): ?string
    {
        return 'Consejo de dirección';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_any_consejo_direccion') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create_consejo_direccion') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('update_consejo_direccion') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('delete_consejo_direccion') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return ConsejoDireccionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConsejoDireccionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConsejoDireccions::route('/'),
            'create' => CreateConsejoDireccion::route('/create'),
            'view' => ViewConsejoDireccion::route('/{record}'),
            'edit' => EditConsejoDireccion::route('/{record}/edit'),
        ];
    }
}