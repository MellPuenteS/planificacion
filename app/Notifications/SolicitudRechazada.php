<?php

namespace App\Notifications;

use App\Models\SolicitudAsignacion;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SolicitudRechazada extends Notification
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
            ->title('Solicitud rechazada')
            ->body("{$this->solicitud->destinatario->name} rechazó tu solicitud. Motivo: {$this->solicitud->motivo_rechazo}")
            ->icon('heroicon-o-x-circle')
            ->iconColor('danger')
            ->getDatabaseMessage();
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}