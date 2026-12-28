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
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateAcuerdo extends CreateRecord
{
    protected static string $resource = AcuerdoResource::class;

    public function create(bool $another = false): void
    {
        $data = $this->form->getState();

        if (empty($data['es_fijo']) && blank($data['consejo_chequeo_id']) && filled($data['fecha_cumplimiento'])) {
            $sugerido = AcuerdoForm::consejoSugerido($data['fecha_cumplimiento']);

            if (! $sugerido) {
                $this->mountAction('confirmar_crear_consejo', arguments: ['data' => $data]);
                return;
            }

            $data['consejo_chequeo_id'] = $sugerido->id;
        }

        $this->form->fill($data);
        parent::create();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirmar_crear_consejo')
                ->label('Crear consejo de chequeo')
                ->modalHeading('Confirmar creación de consejo de dirección')
                ->modalDescription('No existe un consejo ordinario para la fecha de cumplimiento. Ajuste los datos del nuevo consejo (primer miércoles del mes correspondiente a las 09:00) y confirme.')
                ->modalWidth('lg')
                ->form([
                    DateTimePicker::make('fecha_hora')
                        ->label('Fecha y hora del consejo')
                        ->required(),
                    TextInput::make('lugar')
                        ->label('Lugar')
                        ->default('Sala de Consejo de Dirección')
                        ->required(),
                    Select::make('tipo')
                        ->label('Tipo')
                        ->options(['ordinario' => 'Ordinario', 'extraordinario' => 'Extraordinario'])
                        ->default('ordinario')
                        ->required(),
                    Select::make('estado')
                        ->label('Estado')
                        ->options(['programado' => 'Programado'])
                        ->default('programado')
                        ->required(),
                ])
                ->fillForm(function (array $arguments): array {
                    $data = $arguments['data'] ?? [];
                    $fecha = $data['fecha_cumplimiento'] ?? now()->toDateString();
                    $fechaSugerida = AcuerdoForm::primerMiercolesParaChequeo($fecha);

                    return [
                        'fecha_hora' => $fechaSugerida,
                        'lugar' => 'Sala de Consejo de Dirección',
                        'tipo' => 'ordinario',
                        'estado' => 'programado',
                    ];
                })
                ->action(function (array $data, array $arguments): void {
                    $acuerdoData = $arguments['data'] ?? [];
                    $consejo = $this->crearConsejoConPlantillas($data);
                    $acuerdoData['consejo_chequeo_id'] = $consejo->id;

                    $this->form->fill($acuerdoData);
                    parent::create();

                    Notification::make()
                        ->title('Consejo creado y acuerdo guardado')
                        ->body("Se creó el consejo para el {$consejo->fecha_hora->format('d/m/Y H:i')} y se guardó el acuerdo.")
                        ->success()
                        ->send();
                })
                ->cancelParentActions(),
        ];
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