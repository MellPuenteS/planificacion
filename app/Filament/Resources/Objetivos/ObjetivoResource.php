<?php

namespace App\Filament\Resources\Objetivos;

use App\Filament\Resources\Objetivos\Pages\CreateObjetivo;
use App\Filament\Resources\Objetivos\Pages\EditObjetivo;
use App\Filament\Resources\Objetivos\Pages\ListObjetivos;
use App\Filament\Resources\Objetivos\Schemas\ObjetivoForm;
use App\Filament\Resources\Objetivos\Tables\ObjetivosTable;
use App\Models\Objetivo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ObjetivoResource extends Resource
{
    protected static ?string $model = Objetivo::class;

    protected static ?string $navigationLabel = 'Objetivos';

    protected static ?string $modelLabel = 'objetivo';

    protected static ?string $pluralModelLabel = 'objetivos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?int $navigationSort = 40;

    /**
     * Los objetivos y tareas principales se gestionan dentro de cada Plan
     * Anual General, en su pestaña correspondiente. No hace falta un listado
     * global en el menú lateral.
     */
    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Plan Anual RHD';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_any_objetivo') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create_objetivo');
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('update_objetivo') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('delete_objetivo') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return ObjetivoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ObjetivosTable::configure($table);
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
            'index' => ListObjetivos::route('/'),
            'create' => CreateObjetivo::route('/create'),
            'edit' => EditObjetivo::route('/{record}/edit'),
        ];
    }
}
