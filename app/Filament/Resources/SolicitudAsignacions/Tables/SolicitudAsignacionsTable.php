<?php

namespace App\Filament\Resources\SolicitudAsignacions\Tables;

use App\Models\SolicitudAsignacion;
use App\Services\Hierarchy\ActivityAssignmentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SolicitudAsignacionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('asignador.name')
                    ->label('Solicita')
                    ->description(fn ($record) => $record->asignador->area?->name),
                TextColumn::make('actividadOrigen.descripcion')
                    ->label('Actividad')
                    ->limit(50),
                TextColumn::make('estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pendiente' => 'warning',
                        'aceptada' => 'success',
                        'rechazada' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->options([
                        'pendiente' => 'Pendientes',
                        'aceptada' => 'Aceptadas',
                        'rechazada' => 'Rechazadas',
                    ])
                   // ->default('pendiente'), // Por defecto muestra las pendientes
            ])
            ->recordActions([
                Action::make('aceptar')
                    ->label('Aceptar')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (SolicitudAsignacion $record) => $record->estado === 'pendiente')
                    ->action(function (SolicitudAsignacion $record) {
                        $service = app(ActivityAssignmentService::class);
                        $service->aceptarSolicitud($record);
                        
                        Notification::make()
                            ->title('Solicitud aceptada')
                            ->body('La actividad se ha añadido a tu plan de trabajo.')
                            ->success()
                            ->send();
                    }),
                                    Action::make('reasignar')
                    ->label('Reasignar')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (SolicitudAsignacion $record) => $record->estado === 'rechazada')
                    ->url(fn (SolicitudAsignacion $record) => \App\Filament\Resources\Actividads\ActividadResource::getUrl('index', [
                        'tableAction' => 'asignar',
                        'tableActionRecord' => $record->actividad_origen_id,
                    ]))
                    ->openUrlInNewTab(),

                Action::make('rechazar')
                    ->label('Rechazar')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->schema([
                        Textarea::make('motivo_rechazo')
                            ->label('Motivo del rechazo')
                            ->required(),
                    ])
                    ->visible(fn (SolicitudAsignacion $record) => $record->estado === 'pendiente')
                    ->action(function (SolicitudAsignacion $record, array $data) {
                        $service = app(ActivityAssignmentService::class);
                        $service->rechazarSolicitud($record, $data['motivo_rechazo']);
                        
                        Notification::make()
                            ->title('Solicitud rechazada')
                            ->body('El asignador original ha sido notificado.')
                            ->danger()
                            ->send();
                    }),
            ]);
    }
}