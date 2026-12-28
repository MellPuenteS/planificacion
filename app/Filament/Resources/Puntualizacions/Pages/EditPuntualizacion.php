<?php

namespace App\Filament\Resources\Puntualizacions\Pages;

use App\Filament\Resources\Puntualizacions\PuntualizacionResource;
use App\Models\Puntualizacion;
use App\Models\User;
use App\Services\GeneratePuntualizacion;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPuntualizacion extends EditRecord
{
    protected static string $resource = PuntualizacionResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();
        $record = $this->getRecord();

        abort_unless($user instanceof User && $record instanceof Puntualizacion, 403);

        $data['plan_trabajo_id'] = $record->plan_trabajo_id;
        $data['anio'] = $record->anio;
        $data['mes'] = $record->mes;
        $data['area_id'] = $record->area_id;

        if ($user->hasRole('director')) {
            abort_if($user->area_id === null, 403);
            $data['area_id'] = $user->area_id;
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generar')
                ->label('Generar desde el PAA')
                ->icon(Heroicon::OutlinedArrowPath)
                ->requiresConfirmation()
                ->modalHeading('Generar propuesta desde el PAA')
                ->modalDescription('Se agregarán las actividades del Plan Anual de Actividades que caen en el mes. Las que ya existen no se duplican.')
                ->action(function (Puntualizacion $record): void {
                    $creadas = app(GeneratePuntualizacion::class)->generar($record);

                    Notification::make()
                        ->title($creadas > 0
                            ? "Se agregaron {$creadas} actividades al modelo de puntualización."
                            : 'No se encontraron actividades nuevas para ese mes.')
                        ->success()
                        ->send();

                    $this->redirect(PuntualizacionResource::getUrl('edit', ['record' => $record]));
                }),
            DeleteAction::make(),
        ];
    }
}
