<?php

namespace App\Filament\Resources\Acuerdos\Pages;

use App\Filament\Resources\Acuerdos\AcuerdoResource;
use App\Filament\Resources\Acuerdos\Schemas\AcuerdoForm;
use App\Models\ConsejoDireccion;
use App\Models\PlanTema;
use App\Models\PlantillaConsejoAcuerdo;
use App\Models\PlantillaConsejoPunto;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditAcuerdo extends EditRecord
{
    protected static string $resource = AcuerdoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirmar_crear_consejo')
                ->label('Crear consejo de chequeo')
                ->modalHeading('Confirmar creación de consejo de dirección')
                ->modalDescription('No existe un consejo ordinario para la fecha de cumplimiento. Ajuste los datos del nuevo consejo (primer miércoles del mes correspondiente a las 09:00) y confirme.')
                ->modalWidth('lg')
                ->form([
                    DateTimePicker::make('fecha_hora')->label('Fecha y hora del consejo')->required(),
                    TextInput::make('lugar')->label('Lugar')->default('Sala de Consejo de Dirección')->required(),
                    Select::make('tipo')->label('Tipo')->options(['ordinario' => 'Ordinario', 'extraordinario' => 'Extraordinario'])->default('ordinario')->required(),
                    Select::make('estado')->label('Estado')->options(['programado' => 'Programado'])->default('programado')->required(),
                ])
                ->fillForm(function (): array {
                    $fecha = $this->record->fecha_cumplimiento ?? now()->toDateString();
                    return [
                        'fecha_hora' => AcuerdoForm::primerMiercolesParaChequeo($fecha),
                        'lugar' => 'Sala de Consejo de Dirección',
                        'tipo' => 'ordinario',
                        'estado' => 'programado',
                    ];
                })
                ->action(function (array $data): void {
                    $consejo = $this->crearConsejoConPlantillas($data);
                    $this->record->update(['consejo_chequeo_id' => $consejo->id]);

                    Notification::make()
                        ->title('Consejo creado y acuerdo actualizado')
                        ->body("Se creó el consejo para el {$consejo->fecha_hora->format('d/m/Y H:i')} y se vinculó al acuerdo.")
                        ->success()
                        ->send();

                    $this->redirect($this->getResource()::getUrl('edit', ['record' => $this->record]));
                })
                ->cancelParentActions(),

            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (empty($data['es_fijo']) && blank($data['consejo_chequeo_id']) && filled($data['fecha_cumplimiento'])) {
            $sugerido = AcuerdoForm::consejoSugerido($data['fecha_cumplimiento']);

            if (! $sugerido) {
                $this->mountAction('confirmar_crear_consejo');
                $this->halt();
            }

            $data['consejo_chequeo_id'] = $sugerido->id;
        }

        return $data;
    }

    private function crearConsejoConPlantillas(array $data): ConsejoDireccion
{
    $consejo = ConsejoDireccion::create($data);

    foreach (PlantillaConsejoPunto::activos()->paraArea($consejo->area_id)->get() as $p) {
        PlanTema::create([
            'consejo_direccion_id' => $consejo->id,
            'titulo' => $p->titulo,
            'orden' => $p->orden,
            'es_recurrente' => true,
            'categoria' => 'general',
        ]);
    }

    // ❌ NO crear acuerdos permanentes aquí.
    // Los acuerdos permanentes se crean una sola vez en abrirAnio().

    return $consejo;
}
}