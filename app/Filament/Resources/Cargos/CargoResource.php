<?php

namespace App\Filament\Resources\Cargos;

use App\Filament\Resources\Cargos\Pages\CreateCargo;
use App\Filament\Resources\Cargos\Pages\EditCargo;
use App\Filament\Resources\Cargos\Pages\ListCargos;
use App\Filament\Resources\Cargos\Schemas\CargoForm;
use App\Filament\Resources\Cargos\Tables\CargosTable;
use App\Models\Chumano\Cargo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CargoResource extends Resource
{
    protected static ?string $model = Cargo::class;

    protected static ?string $navigationLabel = 'Cargos';

    protected static ?string $modelLabel = 'cargo';

    protected static ?string $pluralModelLabel = 'cargos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return 'Administración';
    }

    public static function canAccess(): bool
    {
        return (auth()->user()?->hasRole('administrador') ?? false)
            && (auth()->user()?->can('view_any_cargo') ?? false);
    }

    public static function canCreate(): bool
    {
        return (auth()->user()?->hasRole('administrador') ?? false)
            && (auth()->user()?->can('create_cargo') ?? false);
    }

    public static function canEdit(Model $record): bool
    {
        return (auth()->user()?->hasRole('administrador') ?? false)
            && (auth()->user()?->can('update_cargo') ?? false);
    }

    public static function canDelete(Model $record): bool
    {
        return (auth()->user()?->hasRole('administrador') ?? false)
            && (auth()->user()?->can('delete_cargo') ?? false)
            && ! $record->areas()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return CargoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CargosTable::configure($table);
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
            'index' => ListCargos::route('/'),
            'create' => CreateCargo::route('/create'),
            'edit' => EditCargo::route('/{record}/edit'),
        ];
    }
}
