<?php

namespace App\Notifications;

use App\Models\SolicitudAsignacion;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SolicitudAceptada extends Notification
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
            ->title('Solicitud aceptada')
            ->body("{$this->solicitud->destinatario->name} aceptó tu solicitud de asignación. La actividad ya está en su plan.")
            ->icon('heroicon-o-check-circle')
            ->iconColor('success')
            ->getDatabaseMessage();
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}