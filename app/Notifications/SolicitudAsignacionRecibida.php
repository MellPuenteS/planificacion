<?php

namespace App\Notifications;

use App\Models\SolicitudAsignacion;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SolicitudAsignacionRecibida extends Notification
{
    use Queueable;

    public function __construct(
        public SolicitudAsignacion $solicitud,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

   public function toDatabase(object $notifiable): array
{
    return FilamentNotification::make()
        ->title('Solicitud de asignación pendiente')
        ->body("{$this->solicitud->asignador->name} te solicita aceptar una actividad de otra área: {$this->solicitud->actividadOrigen->descripcion}")
        ->icon('heroicon-o-hand-raised')
        ->iconColor('warning')
        ->actions([
            Action::make('revisar')
                ->label('Revisar solicitud')
                ->url('/admin') // Temporal hasta que creemos la pantalla de solicitudes
                ->button(),
        ])
        ->getDatabaseMessage();
}

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}