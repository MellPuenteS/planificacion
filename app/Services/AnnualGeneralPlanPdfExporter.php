<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\Objetivo;
use App\Models\PlanTrabajo;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;

class AnnualGeneralPlanPdfExporter
{
    /**
     * Etiquetas cortas de los meses, como en el formato impreso.
     *
     * @var array<int, string>
     */
    public const MONTH_LABELS = [
        1 => 'E',
        2 => 'F',
        3 => 'M',
        4 => 'A',
        5 => 'M',
        6 => 'J',
        7 => 'J',
        8 => 'A',
        9 => 'S',
        10 => 'O',
        11 => 'N',
        12 => 'D',
    ];

    public function filename(PlanTrabajo $plan): string
    {
        return sprintf('plan-anual-rhd-%s.pdf', $plan->anio);
    }

    public function render(PlanTrabajo $plan): string
    {
        $plan->loadMissing('usuario');

        $html = view('pdf.plan-anual-general', [
            'plan' => $plan,
            'objetivos' => $this->objetivos($plan),
            'tareas' => $this->tareas($plan),
            'rows' => $this->rows($plan),
            'monthLabels' => self::MONTH_LABELS,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->addInfo('Title', "Plan Anual RHD {$plan->anio}");
        $dompdf->addInfo('Subject', 'Documento confidencial');
        $dompdf->addInfo('Creator', 'Sistema de Planificación');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            $canvas->get_width() / 2 - 58,
            $canvas->get_height() - 18,
            'DOCUMENTO CONFIDENCIAL · Página {PAGE_NUM} de {PAGE_COUNT}',
            'Helvetica',
            7,
            [0.35, 0.35, 0.35],
        );

        return $dompdf->output();
    }

    /**
     * Objetivos del plan general con todos sus indicadores. Se exportan antes
     * de las tareas y de las actividades, como en el formato oficial.
     *
     * @return array<int, array{
     *     numero: int,
     *     descripcion: string,
     *     lineamiento: string|null,
     *     indicadores: list<array{indicador: string|null, um: string|null, meta: string|null}>
     * }>
     */
    public function objetivos(PlanTrabajo $plan): array
    {
        return $plan->objetivos()
            ->where('tipo', Objetivo::TIPO_OBJETIVO)
            ->with('indicadores')
            ->orderBy('orden')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(static function (Objetivo $objetivo, int $index): array {
                $indicadores = $objetivo->indicadores
                    ->map(static fn ($indicador): array => [
                        'indicador' => $indicador->indicador,
                        'um' => $indicador->um,
                        'meta' => $indicador->meta,
                    ])
                    ->values()
                    ->all();

                // Compatibilidad con objetivos antiguos que guardaban un
                // único indicador en las columnas simples.
                if ($indicadores === [] && (
                    $objetivo->indicador !== null
                    || $objetivo->um !== null
                    || $objetivo->meta !== null
                )) {
                    $indicadores[] = [
                        'indicador' => $objetivo->indicador,
                        'um' => $objetivo->um,
                        'meta' => $objetivo->meta,
                    ];
                }

                return [
                    'numero' => $index + 1,
                    'descripcion' => (string) $objetivo->descripcion,
                    'lineamiento' => $objetivo->lineamiento,
                    'indicadores' => $indicadores,
                ];
            })
            ->all();
    }

    /**
     * Tareas principales: solo descripción y lineamiento.
     *
     * @return array<int, array{numero: int, descripcion: string, lineamiento: string|null}>
     */
    public function tareas(PlanTrabajo $plan): array
    {
        return $plan->objetivos()
            ->where('tipo', Objetivo::TIPO_TAREA)
            ->orderBy('orden')
            ->orderBy('id')
            ->get(['id', 'orden', 'descripcion', 'lineamiento'])
            ->values()
            ->map(static fn (Objetivo $tarea, int $index): array => [
                'numero' => $index + 1,
                'descripcion' => (string) $tarea->descripcion,
                'lineamiento' => $tarea->lineamiento,
            ])
            ->all();
    }

    /**
     * Construye las filas del documento con las fechas de cada mes.
     *
     * @return array<int, array{
     *     nivel: string,
     *     descripcion: string,
     *     distintivo: string|null,
     *     dirige: string|null,
     *     lugar: string|null,
     *     participantes: string|null,
     *     hora: string|null,
     *     numero: string|null,
     *     months: array<int, list<string>>
     * }>
     */
    public function rows(PlanTrabajo $plan): array
    {
        $activities = $plan->actividades()
            ->select([
                'id',
                'parent_id',
                'nivel',
                'descripcion',
                'distintivo',
                'dirige',
                'lugar',
                'participantes',
                'hora_inicio',
                'hora_fin',
                'numero_fuente',
                'orden',
            ])
            ->with(['ocurrencias:id,actividad_id,fecha_inicio,fecha_fin,hora_inicio,hora_fin'])
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $activitiesById = $activities->keyBy('id');
        $containersWithActivities = [];

        foreach ($activities as $activity) {
            if (in_array($activity->nivel, [
                EstructuraPlanAnualNodo::NIVEL_CAPITULO,
                EstructuraPlanAnualNodo::NIVEL_GRUPO,
                EstructuraPlanAnualNodo::NIVEL_SUBGRUPO,
            ], true)) {
                continue;
            }

            $parent = $activitiesById->get($activity->parent_id);

            while ($parent instanceof Actividad) {
                if (in_array($parent->nivel, [
                    EstructuraPlanAnualNodo::NIVEL_CAPITULO,
                    EstructuraPlanAnualNodo::NIVEL_GRUPO,
                ], true)) {
                    $containersWithActivities[$parent->id] = true;
                }

                $parent = $activitiesById->get($parent->parent_id);
            }
        }

        $activities = $activities->filter(function (Actividad $activity) use ($containersWithActivities): bool {
            if ($activity->nivel === EstructuraPlanAnualNodo::NIVEL_SUBGRUPO) {
                return false;
            }

            if (in_array($activity->nivel, [
                EstructuraPlanAnualNodo::NIVEL_CAPITULO,
                EstructuraPlanAnualNodo::NIVEL_GRUPO,
            ], true)) {
                return isset($containersWithActivities[$activity->id]);
            }

            return true;
        })->values();

        $year = (int) $plan->anio;
        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $yearEnd = Carbon::create($year, 12, 31)->endOfDay();

        $sequence = 0;

        return $activities->map(function (Actividad $activity) use ($year, $yearStart, $yearEnd, &$sequence): array {
            $months = array_fill(1, 12, []);

            foreach ($activity->ocurrencias as $occurrence) {
                if ($occurrence->fecha_inicio === null) {
                    continue;
                }

                $from = $occurrence->fecha_inicio->copy()->startOfDay();
                $to = ($occurrence->fecha_fin ?? $occurrence->fecha_inicio)->copy()->endOfDay();

                if ($to->lt($yearStart) || $from->gt($yearEnd)) {
                    continue;
                }

                $from = $from->lt($yearStart) ? $yearStart->copy() : $from;
                $to = $to->gt($yearEnd) ? $yearEnd->copy() : $to;

                for ($month = (int) $from->month; $month <= (int) $to->month; $month++) {
                    $monthStart = Carbon::create($year, $month, 1)->startOfDay();
                    $monthEnd = $monthStart->copy()->endOfMonth();

                    $segmentStart = $from->gt($monthStart) ? $from->copy() : $monthStart;
                    $segmentEnd = $to->lt($monthEnd) ? $to->copy() : $monthEnd;

                    if ($segmentEnd->lt($segmentStart)) {
                        continue;
                    }

                    $months[$month][] = $this->formatSegment($segmentStart, $segmentEnd);
                }
            }

            foreach ($months as $month => $dates) {
                $dates = array_values(array_unique($dates));
                sort($dates, SORT_NATURAL);
                $months[$month] = $dates;
            }

            $level = $activity->nivel ?? 'actividad';
            $isSection = in_array($level, ['capitulo', 'grupo'], true);

            if (! $isSection) {
                $sequence++;
            }

            return [
                'nivel' => $level,
                'descripcion' => $activity->descripcion,
                'distintivo' => $activity->distintivo,
                'dirige' => $activity->dirige,
                'lugar' => $activity->lugar,
                'participantes' => $activity->participantes,
                'hora' => $activity->horaFormateada(),
                'numero' => $activity->numero_fuente ?: ($isSection ? null : (string) $sequence),
                'months' => $months,
            ];
        })->all();
    }

    private function formatSegment(Carbon $start, Carbon $end): string
    {
        if ($start->isSameDay($end)) {
            return (string) $start->day;
        }

        return $start->day.'-'.$end->day;
    }
}
