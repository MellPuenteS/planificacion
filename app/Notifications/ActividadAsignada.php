<?php

namespace App\Notifications;

use App\Models\Actividad;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ActividadAsignada extends Notification
{
    use Queueable;

    public function __construct(
        public Actividad $actividad,
        public User $asignador,
    ) {}

    /**
     * Canales: solo base de datos (campanita).
     * Si quieres también por email: return ['database', 'mail'];
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Cómo se ve en la campanita de Filament.
     */
  public function toDatabase(object $notifiable): array
{
    // 🔑 Usar la clase del Resource para generar la URL correcta
    $url = \App\Filament\Resources\PlanTrabajos\PlanTrabajoResource::getUrl('edit', [
        'record' => $this->actividad->plan_trabajo_id,
    ]);

    return FilamentNotification::make()
        ->title('Nueva actividad asignada')
        ->body("{$this->asignador->name} te asignó: {$this->actividad->descripcion}")
        ->icon('heroicon-o-user-plus')
        ->iconColor('info')
        ->actions([
            Action::make('ver')
                ->label('Ver plan')
                ->url($url)
                ->button(),
        ])
        ->getDatabaseMessage();
}
    /**
     * Formato para email (opcional, si algún día lo activas).
     */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}