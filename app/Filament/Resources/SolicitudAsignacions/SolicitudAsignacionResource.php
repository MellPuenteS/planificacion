<?php

namespace App\Filament\Resources\SolicitudAsignacions;

use App\Filament\Resources\SolicitudAsignacions\Pages\ListSolicitudAsignacions;
use App\Filament\Resources\SolicitudAsignacions\Pages\ViewSolicitudAsignacion;
use App\Filament\Resources\SolicitudAsignacions\Tables\SolicitudAsignacionsTable;
use App\Models\SolicitudAsignacion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SolicitudAsignacionResource extends Resource
{
    protected static ?string $model = SolicitudAsignacion::class;

    protected static ?string $navigationLabel = 'Solicitudes de asignación';
    protected static ?string $modelLabel = 'solicitud';
    protected static ?string $pluralModelLabel = 'solicitudes';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Individual';
    }

    // Solo administradores o quienes tengan permiso
    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(['administrador', 'director', 'especialista']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false; // No se crean manualmente desde la UI
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery()->with(['actividadOrigen', 'asignador', 'destinatario']);

        // Si es admin, ve todo. Si no, solo ve las que le enviaron a él.
        if (!$user->hasRole('administrador')) {
            $query->where('destinatario_id', $user->id);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return SolicitudAsignacionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSolicitudAsignacions::route('/'),
            'view' => ViewSolicitudAsignacion::route('/{record}'),
        ];
    }
}