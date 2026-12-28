<?php

namespace App\Livewire;

use App\Models\Acuerdo;
use App\Models\ConsejoDireccion;
use App\Services\AcuerdoService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ChequearAcuerdoButton extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public Acuerdo $acuerdo;
    public int $consejoId;

    public function mount(Acuerdo $acuerdo, int $consejoId): void
    {
        $this->acuerdo = $acuerdo;
        $this->consejoId = $consejoId;
    }

    public function chequearAction(): Action
    {
        return Action::make('chequear')
            ->label('Chequear Acuerdo')
            ->modalHeading('Chequear Acuerdo')
            ->modalWidth('lg')
            ->form([
                Textarea::make('redaccion')
                    ->label('Acuerdo')
                    ->disabled()
                    ->default($this->acuerdo->descripcion),
                Select::make('resultado')
                    ->label('Resultado')
                    ->options([
                        'cumplido' => 'Cumplido',
                        'no_cumplido' => 'No cumplido',
                        'extendido' => 'Extender fecha',
                        'escalado' => 'Escalar',
                    ])
                    ->required()
                    ->live(),
                DatePicker::make('nueva_fecha_cumplimiento')
                    ->label('Nueva fecha de cumplimiento')
                    ->visible(fn (callable $get) => $get('resultado') === 'extendido')
                    ->required(fn (callable $get) => $get('resultado') === 'extendido'),
                Textarea::make('observaciones')
                    ->label('Observaciones')
                    ->rows(3),
            ])
            ->action(function (array $data) {
                $consejo = ConsejoDireccion::find($this->consejoId);
                app(AcuerdoService::class)->chequear($this->acuerdo, $data, $consejo);

                Notification::make()
                    ->title('Chequeo registrado')
                    ->body("El acuerdo #{$this->acuerdo->numero} se marcó como {$data['resultado']}.")
                    ->success()
                    ->send();

                $this->redirect(request()->header('Referer') ?? url()->current());
            });
    }

    public function render(): View
    {
        return view('livewire.chequear-acuerdo-button');
    }
}