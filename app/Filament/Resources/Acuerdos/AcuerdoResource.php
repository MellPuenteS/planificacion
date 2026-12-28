<?php

namespace App\Filament\Resources\Acuerdos;

use App\Filament\Resources\Acuerdos\Pages\CreateAcuerdo;
use App\Filament\Resources\Acuerdos\Pages\EditAcuerdo;
use App\Filament\Resources\Acuerdos\Pages\ListAcuerdos;
use App\Filament\Resources\Acuerdos\Schemas\AcuerdoForm;
use App\Filament\Resources\Acuerdos\Tables\AcuerdosTable;
use App\Models\Acuerdo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AcuerdoResource extends Resource
{
    protected static ?string $model = Acuerdo::class;

    protected static ?string $navigationLabel = 'Acuerdos';

    protected static ?string $modelLabel = 'acuerdo';

    protected static ?string $pluralModelLabel = 'acuerdos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getNavigationGroup(): ?string
    {
        return 'Consejo de dirección';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_any_acuerdo') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create_acuerdo');
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('update_acuerdo') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('delete_acuerdo') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return AcuerdoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AcuerdosTable::configure($table);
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
            'index' => ListAcuerdos::route('/'),
            'create' => CreateAcuerdo::route('/create'),
            'edit' => EditAcuerdo::route('/{record}/edit'),
        ];
    }
}
