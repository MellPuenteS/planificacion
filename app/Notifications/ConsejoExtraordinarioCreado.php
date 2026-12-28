<?php

namespace App\Notifications;

use App\Models\ConsejoDireccion;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class ConsejoExtraordinarioCreado extends Notification
{
    public function __construct(
        public ConsejoDireccion $consejo,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $url = \App\Filament\Resources\ConsejoDireccions\ConsejoDireccionResource::getUrl('index');

        return FilamentNotification::make()
            ->title('¡ATENCIÓN: Consejo Extraordinario!')
            ->body("Se ha convocado un Consejo Extraordinario para el {$this->consejo->fecha_hora->format('d/m/Y')} a las {$this->consejo->fecha_hora->format('H:i')} en {$this->consejo->lugar}.")
            ->icon('heroicon-o-exclamation-triangle')
            ->iconColor('danger')
            ->actions([
                Action::make('ver')
                    ->label('Ver Consejos')
                    ->url($url)
                    ->button(),
            ])
            ->getDatabaseMessage();
    }
}