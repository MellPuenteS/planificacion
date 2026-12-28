<?php

namespace App\Notifications;

use App\Models\ConsejoDireccion;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class ConsejoEntidadCreado extends Notification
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
            ->title('Nuevo Consejo de Dirección de la Entidad')
            ->body("Se ha programado un Consejo de Dirección para el {$this->consejo->fecha_hora->format('d/m/Y')} a las {$this->consejo->fecha_hora->format('H:i')} en {$this->consejo->lugar}.")
            ->icon('heroicon-o-building-office')
            ->iconColor('success')
            ->actions([
                Action::make('ver')
                    ->label('Ver Consejos')
                    ->url($url)
                    ->button(),
            ])
            ->getDatabaseMessage();
    }
}