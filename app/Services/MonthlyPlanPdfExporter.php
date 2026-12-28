<?php

namespace App\Services;

use App\Models\PlanItem;
use App\Models\PlanMes;
use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;

class MonthlyPlanPdfExporter
{
    private const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    public function filename(PlanMes $plan): string
    {
        $tipo = $plan->esIndividual() ? 'plan-individual' : 'plan-mensual';
        $anio = (int) ($plan->planTrabajo?->anio ?? now()->year);
        $mes = str_pad((string) $plan->mes, 2, '0', STR_PAD_LEFT);

        return sprintf('%s-%d-%s.pdf', $tipo, $anio, $mes);
    }

    public function render(PlanMes $plan): string
    {
        $plan->loadMissing(['planTrabajo.usuario', 'planTrabajo.area', 'items']);

        $view = $plan->esIndividual()
            ? 'pdf.plan-mensual'
            : 'pdf.plan-mensual-area';

        $data = [
            'plan' => $plan,
            'tareas' => $this->tareas($plan),
            'titulo' => $this->titulo($plan),
        ];

        if ($plan->esIndividual()) {
            $data['semanas'] = $this->semanas($plan);
        } else {
            $data['items'] = $this->items($plan);
        }

        $html = view($view, $data)->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->addInfo('Title', $this->titulo($plan));
        $dompdf->addInfo('Creator', 'Sistema de Planificación');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            $canvas->get_width() / 2 - 30,
            $canvas->get_height() - 18,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            'Helvetica',
            7,
            [0.35, 0.35, 0.35],
        );

        return $dompdf->output();
    }

    public function titulo(PlanMes $plan): string
    {
        $anio = (int) ($plan->planTrabajo?->anio ?? now()->year);
        $tipo = $plan->esIndividual() ? 'INDIVIDUAL' : 'MENSUAL';
        $mes = mb_strtoupper(PlanMes::nombreMes($plan->mes), 'UTF-8');

        return "PLAN DE TRABAJO {$tipo} PARA EL MES DE {$mes} DEL {$anio}";
    }

    /**
     * Tareas principales numeradas, con su lineamiento.
     *
     * @return list<array{numero: int, descripcion: string, lineamiento: string|null}>
     */
    public function tareas(PlanMes $plan): array
    {
        return collect($plan->tareasPrincipales())
            ->values()
            ->map(static fn (array $tarea, int $index): array => [
                'numero' => $index + 1,
                'descripcion' => $tarea['descripcion'],
                'lineamiento' => $tarea['lineamiento'],
            ])
            ->all();
    }

    /**
     * Semanas del mes de lunes a domingo. Cada semana es una lista de siete
     * días; los días que no pertenecen al mes se dejan en blanco.
     *
     * @return list<list<array{
     *     fecha: string,
     *     dia: int,
     *     nombre: string,
     *     del_mes: bool,
     *     entradas: list<array{hora: string|null, descripcion: string}>
     * }>>
     */
    public function semanas(PlanMes $plan): array
    {
        $anio = (int) ($plan->planTrabajo?->anio ?? now()->year);
        $inicioMes = CarbonImmutable::create($anio, (int) $plan->mes, 1);
        $inicio = $inicioMes->startOfWeek(CarbonImmutable::MONDAY);
        $fin = $inicioMes->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $entradas = $plan->items
            ->groupBy(fn (PlanItem $item): string => $item->fecha?->toDateString() ?? '');

        $semanas = [];
        $semana = [];
        $indice = 0;

        for ($fecha = $inicio; $fecha->lessThanOrEqualTo($fin); $fecha = $fecha->addDay()) {
            $clave = $fecha->toDateString();

            $semana[] = [
                'fecha' => $clave,
                'dia' => (int) $fecha->format('j'),
                'nombre' => self::DIAS[$indice % 7],
                'del_mes' => (int) $fecha->month === (int) $plan->mes && (int) $fecha->year === $anio,
                'entradas' => $entradas->get($clave, collect())
                    ->map(fn (PlanItem $item): array => [
                        'hora' => $this->hora($item),
                        'descripcion' => trim((string) $item->descripcion),
                    ])
                    ->filter(fn (array $entrada): bool => $entrada['descripcion'] !== '')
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

    private function hora(PlanItem $item): ?string
    {
        if (blank($item->hora_inicio)) {
            return null;
        }

        $inicio = substr((string) $item->hora_inicio, 0, 5);

        if (blank($item->hora_fin)) {
            return $inicio;
        }

        return $inicio.'–'.substr((string) $item->hora_fin, 0, 5);
    }

    /**
     * Ocurrencias del mes ordenadas por fecha para el plan mensual del área.
     *
     * @return list<array{
     *     fecha: string,
     *     hora: string|null,
     *     descripcion: string,
     *     lugar: string|null,
     *     dirige: string|null,
     *     participantes: string|null,
     *     estado: string
     * }>
     */
    public function items(PlanMes $plan): array
    {
        return $plan->items
            ->map(fn (PlanItem $item): array => [
                'fecha' => $item->fecha?->format('d/m/Y') ?? '',
                'hora' => $this->hora($item),
                'descripcion' => trim((string) $item->descripcion),
                'lugar' => $item->lugar,
                'dirige' => $item->dirige,
                'participantes' => $item->participantes,
                'estado' => $item->etiquetaEstado(),
            ])
            ->values()
            ->all();
    }
}
