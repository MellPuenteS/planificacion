<?php

namespace App\Filament\Resources\PlanMensuals\Pages;

use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Models\PlanItem;
use App\Models\PlanMes;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

class CalendarioPlanMensual extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PlanMensualResource::class;

    protected string $view = 'filament.resources.plan-mensuals.calendario';

    /**
     * Día abierto en el panel de detalle. Se elige al entrar a la página y
     * luego cambia al pulsar cualquier casilla del calendario.
     */
    public ?string $fechaSeleccionada = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->fechaSeleccionada = $this->fechaInicial();
    }

    public function seleccionarDia(string $fecha): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1) {
            $this->fechaSeleccionada = $fecha;
        }
    }

    public function seleccionarDiaHoy(): void
    {
        $plan = $this->getRecord();

        if (! $plan instanceof PlanMes) {
            return;
        }

        $hoy = CarbonImmutable::now();
        $anio = (int) ($plan->planTrabajo?->anio ?? $hoy->year);

        if ($hoy->year === $anio && $hoy->month === $plan->mes) {
            $this->fechaSeleccionada = $hoy->toDateString();
        }
    }

    /**
     * El día seleccionado, con todas sus entradas, listo para pintar el panel
     * lateral de la vista mensual.
     *
     * @return array<string, mixed>|null
     */
    public function diaSeleccionado(): ?array
    {
        $fecha = $this->fechaSeleccionada;

        if (blank($fecha)) {
            return null;
        }

        foreach ($this->semanas() as $semana) {
            foreach ($semana as $dia) {
                if ($dia['fecha'] === $fecha) {
                    return $dia;
                }
            }
        }

        return null;
    }

    /**
     * Día inicial del panel: hoy si el plan corresponde al mes actual; si no,
     * el primer día con actividades para no abrir un panel vacío.
     */
    private function fechaInicial(): string
    {
        $plan = $this->getRecord();

        if (! $plan instanceof PlanMes) {
            return CarbonImmutable::now()->toDateString();
        }

        $anio = (int) ($plan->planTrabajo?->anio ?? CarbonImmutable::now()->year);
        $mes = (int) ($plan->mes ?: CarbonImmutable::now()->month);
        $hoy = CarbonImmutable::now();

        if ($hoy->year === $anio && $hoy->month === $mes) {
            return $hoy->toDateString();
        }

        foreach ($this->semanas() as $semana) {
            foreach ($semana as $dia) {
                if ($dia['entradas'] !== []) {
                    return $dia['fecha'];
                }
            }
        }

        return CarbonImmutable::create($anio, $mes, 1)->toDateString();
    }

    public function getTitle(): string|Htmlable
    {
        $plan = $this->getRecord();

        if (! $plan instanceof PlanMes) {
            return 'Calendario del plan';
        }

        return 'Calendario · '.PlanMes::nombreMes($plan->mes).' de '.($plan->planTrabajo?->anio ?? now()->year);
    }

    public function getSubheading(): ?string
    {
        $plan = $this->getRecord();

        if (! $plan instanceof PlanMes) {
            return null;
        }

        return $plan->etiquetaTipo().' · '.($plan->planTrabajo?->usuario?->name ?? 'Sin responsable');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Exportar PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('plan-mensual.pdf', $this->getRecord()))
                ->openUrlInNewTab(),
            Action::make('reporte')
                ->label('Reporte de cumplimiento')
                ->icon('heroicon-o-document-chart-bar')
                ->color('gray')
                ->url(fn (): string => static::getResource()::getUrl('reporte', ['record' => $this->getRecord()])),
            Action::make('volver')
                ->label('Volver al plan')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => static::getResource()::getUrl('view', ['record' => $this->getRecord()])),
        ];
    }

    /**
     * Semanas del mes completo, siempre de lunes a domingo, tal como exige el
     * Modelo No. 3 del plan de trabajo individual.
     *
     * @return list<list<array{
     *     fecha: string,
     *     nombre: string,
     *     numero: string,
     *     es_hoy: bool,
     *     del_mes: bool,
     *     entradas: list<array<string, mixed>>
     * }>>
     */
    public function semanas(): array
    {
        $plan = $this->getRecord();

        if (! $plan instanceof PlanMes) {
            return [];
        }

        $anio = (int) ($plan->planTrabajo?->anio ?? now()->year);
        $inicioMes = CarbonImmutable::create($anio, $plan->mes, 1);
        $inicio = $inicioMes->startOfWeek(CarbonImmutable::MONDAY);
        $fin = $inicioMes->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $hoy = CarbonImmutable::now()->toDateString();
        $nombres = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

        $entradas = $plan->items()
            ->get()
            ->groupBy(fn (PlanItem $item): string => $item->fecha?->toDateString() ?? '');

        $semanas = [];
        $semana = [];
        $indice = 0;

        for ($fecha = $inicio; $fecha->lessThanOrEqualTo($fin); $fecha = $fecha->addDay()) {
            $clave = $fecha->toDateString();

            $semana[] = [
                'fecha' => $clave,
                'nombre' => $nombres[$indice % 7],
                'numero' => $fecha->format('d/m'),
                'es_hoy' => $clave === $hoy,
                'del_mes' => $fecha->month === $plan->mes && $fecha->year === $anio,
                'entradas' => $entradas->get($clave, collect())
                    ->map(fn (PlanItem $item): array => [
                        'id' => $item->id,
                        'numero' => $item->numero,
                        'hora' => filled($item->hora_inicio) ? substr((string) $item->hora_inicio, 0, 5) : null,
                        'hora_fin' => filled($item->hora_fin) ? substr((string) $item->hora_fin, 0, 5) : null,
                        'descripcion' => $item->descripcion,
                        'lugar' => $item->lugar,
                        'dirige' => $item->dirige,
                        'participantes' => $item->participantes,
                        'estado' => $item->etiquetaEstado(),
                        'estado_key' => $item->estado,
                        'es_nueva' => $item->es_nueva,
                    ])
                    ->values()
                    ->all(),
            ];

            $indice++;

            if ($indice % 7 === 0) {
                $semanas[] = $semana;
                $semana = [];
            }
        }

        return $semanas;
    }
}
