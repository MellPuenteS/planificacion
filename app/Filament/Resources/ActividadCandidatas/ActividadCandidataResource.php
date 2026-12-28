<?php

namespace App\Filament\Resources\ActividadCandidatas;

use App\Filament\Resources\ActividadCandidatas\Pages\EditActividadCandidata;
use App\Filament\Resources\ActividadCandidatas\Pages\ListActividadCandidatas;
use App\Filament\Resources\ActividadCandidatas\Schemas\ActividadCandidataForm;
use App\Filament\Resources\ActividadCandidatas\Tables\ActividadCandidatasTable;
use App\Models\ActividadCandidata;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ActividadCandidataResource extends Resource
{
    protected static ?string $model = ActividadCandidata::class;

    protected static ?string $navigationLabel = 'Previsualizar y seleccionar actividades';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'actividad candidata';

    protected static ?string $pluralModelLabel = 'actividades candidatas';

    protected static ?string $slug = 'actividades-candidatas';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Plan Anual RHD';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->hasRole('administrador')
            && $user->can('view_any_actividad_candidata');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return (auth()->user()?->hasRole('administrador') ?? false)
            && (auth()->user()?->can('update_actividad_candidata') ?? false)
            && $record->estado !== ActividadCandidata::ESTADO_GENERADA;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['documentoPlanificacion', 'area', 'responsableAsignado', 'ocurrencias']);
    }

    public static function form(Schema $schema): Schema
    {
        return ActividadCandidataForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActividadCandidatasTable::configure($table);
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
            'index' => ListActividadCandidatas::route('/'),
            'edit' => EditActividadCandidata::route('/{record}/edit'),
        ];
    }
}
