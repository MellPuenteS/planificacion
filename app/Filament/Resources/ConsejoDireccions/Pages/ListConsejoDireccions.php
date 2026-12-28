<?php

namespace App\Filament\Resources\ConsejoDireccions\Pages;

use App\Filament\Resources\ConsejoDireccions\ConsejoDireccionResource;
use App\Filament\Pages\ImportarPlanTematico;
use App\Services\PlanTematico\GeneradorPlanAnual;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListConsejoDireccions extends ListRecords
{
    protected static string $resource = ConsejoDireccionResource::class;

    public ?int $anioSeleccionado = null;

    public function mount(): void
    {
        parent::mount();
        $this->anioSeleccionado = $this->anioSeleccionado ?? now()->year;
    }

    public function setAnio($anio): void
    {
        $this->anioSeleccionado = (int) $anio;
        $this->resetTable();
    }

    public function getAniosProperty()
    {
        return \App\Models\ConsejoDireccion::selectRaw('EXTRACT(YEAR FROM fecha_hora) as anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();
    }

    protected function getTableQuery(): ?\Illuminate\Database\Eloquent\Builder
    {
        return parent::getTableQuery()
            ->whereYear('fecha_hora', $this->anioSeleccionado);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importar_plan')
                ->label('Importar Plan (Word)')
                ->icon('heroicon-o-document-arrow-up')
                ->color('success')
                ->url(ImportarPlanTematico::getUrl()),

            Action::make('crear_convocatoria')
                ->label('Nueva Convocatoria')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->url(ConsejoDireccionResource::getUrl('create')),

            Action::make('generar_preplanificacion')
                ->label(fn () => 'Generar Preplanificación ' . ($this->anioSeleccionado + 1))
                ->icon('heroicon-o-calendar-days')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading(fn () => 'Generar Preplanificación ' . ($this->anioSeleccionado + 1))
                ->modalDescription(fn () => 'Esto creará los consejos de dirección para todos los miércoles de ' . ($this->anioSeleccionado + 1) . ', copiando la secuencia de temas de ' . $this->anioSeleccionado . '. ¿Desea continuar?')
                ->action(function () {
                    $generador = new GeneradorPlanAnual();
                    $resultado = $generador->generar($this->anioSeleccionado, $this->anioSeleccionado + 1);

                    if (isset($resultado['error'])) {
                        Notification::make()
                            ->title('Error al generar')
                            ->body($resultado['error'])
                            ->danger()
                            ->send();
                        return;
                    }

                    $consejosCreados = $resultado['consejos_creados'] ?? 0;
                    $temasAsignados = $resultado['temas_asignados'] ?? 0;

                    if ($consejosCreados === 0) {
                        Notification::make()
                            ->title('Preplanificación no generada')
                            ->body('No se crearon nuevos consejos. Los consejos de ' . ($this->anioSeleccionado + 1) . ' ya existían en la base de datos.')
                            ->info()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Preplanificación generada')
                            ->body("Se crearon {$consejosCreados} consejos con {$temasAsignados} temas asignados.")
                            ->success()
                            ->send();
                    }
                }),

            Action::make('exportarPlanTematico')
                ->label('Exportar Plan Temático Anual')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->url(fn () => route('plan-tematico.pdf', ['anio' => $this->anioSeleccionado]))
                ->openUrlInNewTab(),

            Action::make('seleccionar_anio')
                ->label('')
                ->icon('')
                ->view('filament.actions.selector-anio'),
        ];
    }
}