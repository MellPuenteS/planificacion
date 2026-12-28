<?php

namespace App\Filament\Resources\Notificacions\Tables;

use App\Models\Notificacion;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class NotificacionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('consejoDireccion.fecha_hora')
                    ->label('Consejo')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('acuerdo.descripcion')
                    ->label('Acuerdo')
                    ->limit(50)
                    ->searchable(),

                TextColumn::make('usuario.name')
                    ->label('Destinatario')
                    ->sortable()
                    ->visible(fn (): bool => auth()->user()?->hasRole('administrador') ?? false),

                TextColumn::make('tipo_alerta')
                    ->label('Tipo de alerta')
                    ->badge(),

                TextColumn::make('fecha_envio')
                    ->label('Fecha de envío')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'leido' => 'success',
                        'enviado' => 'info',
                        'pendiente' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('marcarLeida')
                    ->label('Marcar como leída')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Notificacion $record): bool => $record->estado !== 'leido'
                        && (
                            auth()->id() === $record->usuario_id
                            || (auth()->user()?->hasRole('administrador') ?? false)
                        ))
                    ->action(function (Notificacion $record): void {
                        $record->marcarComoLeida();

                        FilamentNotification::make()
                            ->title('Notificación marcada como leída')
                            ->success()
                            ->send();
                    }),

                EditAction::make()
                    ->visible(fn (): bool => auth()->user()?->hasRole('administrador') ?? false),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('marcarTodasLeidas')
                        ->label('Marcar seleccionadas como leídas')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->action(function (Collection $records): void {
                            $records->each->marcarComoLeida();

                            FilamentNotification::make()
                                ->title('Notificaciones marcadas como leídas')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make()
                        ->visible(fn (): bool => auth()->user()?->hasRole('administrador') ?? false),
                ]),
            ]);
    }
}