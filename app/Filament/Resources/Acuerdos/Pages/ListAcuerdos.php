<?php

namespace App\Filament\Resources\Acuerdos\Pages;

use App\Filament\Resources\Acuerdos\AcuerdoResource;
use App\Models\Acuerdo;
use App\Services\AcuerdoService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListAcuerdos extends ListRecords
{
    protected static string $resource = AcuerdoResource::class;

    public ?int $anioSeleccionado = null;

    public function mount(): void
    {
        parent::mount();
        $this->anioSeleccionado = $this->anioSeleccionado ?? now()->year;
        $this->asegurarAnio($this->anioSeleccionado);
    }

    public function setAnio($anio): void
    {
        $this->anioSeleccionado = (int) $anio;
        $this->asegurarAnio($this->anioSeleccionado);
        $this->resetTable();
    }

    /**
     * Si el año seleccionado no tiene acuerdos, ejecuta abrirAnio para crear fijos y trasladar pendientes.
     */
    protected function asegurarAnio(int $anio): void
    {
        $existe = Acuerdo::where('anio', $anio)->exists();
        if (! $existe) {
            app(AcuerdoService::class)->abrirAnio($anio);
        }
    }

    public function getAniosProperty(): array
    {
        $anios = Acuerdo::query()
            ->whereNotNull('anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio', 'anio')
            ->mapWithKeys(fn ($valor, $clave) => [(int) $valor => (string) $valor])
            ->toArray();

        // Si no hay años con acuerdos aún, mostrar al menos el actual
        if (empty($anios)) {
            $anios = [now()->year => (string) now()->year];
        }

        return $anios;
    }

    protected function getTableQuery(): ?Builder
    {
        return parent::getTableQuery()
            ->where('anio', $this->anioSeleccionado);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('abrir_anio')
                ->label('Abrir Año')
                ->icon('heroicon-o-calendar-days')
                ->color('warning')
                ->visible(fn (): bool => auth()->user()?->hasAnyRole(['administrador', 'especialista_principal']) ?? false)
                ->requiresConfirmation()
                ->modalHeading('Abrir año de acuerdos')
                ->modalDescription('Se crearán los acuerdos fijos y se trasladarán los pendientes del año anterior. Operación segura e idempotente.')
                ->action(function (): void {
                    $resultado = app(AcuerdoService::class)->abrirAnio($this->anioSeleccionado);

                    Notification::make()
                        ->title("Año {$this->anioSeleccionado} abierto")
                        ->body("Fijos creados: {$resultado['fijos_creados']}. Trasladados: {$resultado['trasladados_creados']}.")
                        ->success()
                        ->send();

                    $this->resetTable();
                }),

            CreateAction::make(),

            Action::make('seleccionar_anio')
                ->label('')
                ->icon('')
                ->view('filament.actions.selector-anio'),
        ];
    }
}