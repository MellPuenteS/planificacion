<?php

namespace App\Notifications;

use App\Models\PlanItem;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class ConsejoExtraordinarioRecordatorio extends Notification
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
            ->title('¡Último aviso: Consejo Extraordinario en 1 HORA!')
            ->body("El Consejo Extraordinario de hoy comienza a las {$this->item->hora_inicio} en {$this->item->lugar}.")
            ->icon('heroicon-o-clock')
            ->iconColor('danger')
            ->actions([
                Action::make('ver')
                    ->label('Ver mi plan')
                    ->url($url)
                    ->button(),
            ])
            ->getDatabaseMessage();
    }
}