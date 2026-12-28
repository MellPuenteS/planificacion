<?php

namespace App\Notifications;

use App\Models\PlanItem;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class ConsejoEntidadRecordatorio extends Notification
{
    public function __construct(
        public PlanItem $item,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $url = \App\Filament\Resources\PlanMensuals\PlanMensualResource::getUrl('index');

        return FilamentNotification::make()
            ->title('Recordatorio: Consejo de Dirección de la Entidad')
            ->body("El Consejo de Dirección se realizará en 3 días ({$this->item->fecha->format('d/m/Y')}) a las {$this->item->hora_inicio}.")
            ->icon('heroicon-o-bell-alert')
            ->iconColor('warning')
            ->actions([
                Action::make('ver')
                    ->label('Ver mi plan')
                    ->url($url)
                    ->button(),
            ])
            ->getDatabaseMessage();
    }
}