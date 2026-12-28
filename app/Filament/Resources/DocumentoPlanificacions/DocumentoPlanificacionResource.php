<?php

namespace App\Filament\Resources\DocumentoPlanificacions;

use App\Filament\Resources\DocumentoPlanificacions\Pages\CreateDocumentoPlanificacion;
use App\Filament\Resources\DocumentoPlanificacions\Pages\ListDocumentoPlanificacions;
use App\Filament\Resources\DocumentoPlanificacions\Pages\ViewDocumentoPlanificacion;
use App\Filament\Resources\DocumentoPlanificacions\Schemas\DocumentoPlanificacionForm;
use App\Filament\Resources\DocumentoPlanificacions\Tables\DocumentoPlanificacionsTable;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DocumentoPlanificacionResource extends Resource
{
    protected static ?string $model = DocumentoPlanificacion::class;

    protected static ?string $navigationLabel = 'Documentos para el Plan Anual';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'documento fuente';

    protected static ?string $pluralModelLabel = 'documentos fuente';

    protected static ?string $slug = 'documentos-planificacion';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Plan Anual RHD';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->hasRole('administrador')
            && $user->can('view_any_documento_planificacion');
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user?->hasRole('administrador')
            && $user->can('create_documento_planificacion');
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canView(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            // Las importaciones efímeras no aparecen en el listado: son
            // documentos confidenciales que solo existen en su ventana de
            // trabajo y se destruyen al guardar.
            ->noEfimeros()
            ->withExists([
                'actividadesCandidatas as tiene_actividades_aprobadas' => fn (Builder $query): Builder => $query
                    ->where('estado', ActividadCandidata::ESTADO_APROBADA)
                    ->where('seleccionada', true)
                    ->whereIn('categoria', ['activity', 'task', 'chapter', 'group']),
            ]);
    }

    /**
     * El enlace directo a una importación efímera debe poder abrirla: el
     * listado nunca la mostrará, pero su ventana de trabajo sí la necesita.
     * Por eso el binding de la ruta no aplica el filtro noEfimeros().
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function form(Schema $schema): Schema
    {
        return DocumentoPlanificacionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DocumentoPlanificacionsTable::configure($table);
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
            'index' => ListDocumentoPlanificacions::route('/'),
            'create' => CreateDocumentoPlanificacion::route('/create'),
            'view' => ViewDocumentoPlanificacion::route('/{record}'),
        ];
    }
}
