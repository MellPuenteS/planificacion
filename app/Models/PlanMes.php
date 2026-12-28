<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanMes extends Model
{
    protected $table = 'plan_meses';

    public const TIPO_MENSUAL = 'mensual';

    public const TIPO_INDIVIDUAL = 'individual';

    public const ESTADO_BORRADOR = 'borrador';

    public const ESTADO_ENVIADO = 'enviado';

    public const ESTADO_APROBADO = 'aprobado';

    /**
     * @var array<int, string>
     */
    public const MESES = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    public static function nombreMes(int|string|null $mes): string
    {
        return self::MESES[(int) $mes] ?? (string) $mes;
    }

    protected $fillable = [
        'plan_trabajo_id',
        'tipo',
        'mes',
        'anio',
        'entidad',
        'tareas_principales',
        'elaborado_por',
        'elaborado_por_cargo',
        'aprobado_por',
        'aprobado_por_cargo',
        'valoracion_cualitativa',
        'informe_cumplimiento',
        'reportado_en',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'mes' => 'integer',
            'anio' => 'integer',
            'tareas_principales' => 'array',
            'informe_cumplimiento' => 'array',
            'reportado_en' => 'datetime',
        ];
    }

    public function planTrabajo(): BelongsTo
    {
        return $this->belongsTo(PlanTrabajo::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlanItem::class)->orderBy('fecha')->orderBy('hora_inicio')->orderBy('id');
    }

    public function objetivos(): HasMany
    {
        return $this->hasMany(Objetivo::class)->orderBy('orden')->orderBy('id');
    }

    /**
     * Objetivos con indicadores del mes (las tareas se consultan aparte).
     */
    public function objetivosDelPlan(): HasMany
    {
        return $this->objetivos()->where('tipo', Objetivo::TIPO_OBJETIVO);
    }

    /**
     * El plan mensual (Modelo No. 2) es el del director; el plan individual
     * (Modelo No. 3) es el del especialista. Ambos comparten la misma tabla y
     * el mismo reporte de cumplimiento.
     */
    public function esIndividual(): bool
    {
        return $this->tipo === self::TIPO_INDIVIDUAL;
    }

    public function etiquetaTipo(): string
    {
        return $this->esIndividual() ? 'Plan individual' : 'Plan mensual';
    }

    /**
     * Año que se reporta en el encabezado del informe. Si el plan no lo trae
     * se usa el año del plan de trabajo que lo contiene.
     */
    public function anioReportado(): int
    {
        return (int) ($this->anio ?? $this->planTrabajo?->anio ?? now()->year);
    }

    /**
     * Informe resumen del plan mensual normalizado: capítulos, grupos y
     * actividades con los conteos que llena el usuario.
     *
     * @return list<array{
     *     nombre: string,
     *     numero: string|null,
     *     grupos: list<array{
     *         nombre: string,
     *         actividades: list<array{
     *             numero: string|null,
     *             descripcion: string,
     *             dias: string|null,
     *             cumplidas: int,
     *             incumplidas: int,
     *             suspendidas: int,
     *             pospuestas: int,
     *             pendientes_ejecutar: int,
     *             pendientes_reportar: int,
     *             tareas_extraplanes: int,
     *             oace_area: string|null,
     *             hora: string|null,
     *             lugar: string|null,
     *             dirige: string|null,
     *             participantes: string|null
     *         }>
     *     }>
     * }>
     */
    public function informeMensual(): array
    {
        $capitulos = $this->informe_cumplimiento;

        if (! is_array($capitulos)) {
            return [];
        }

        return collect($capitulos)
            ->map(function (mixed $capitulo): array {
                $capitulo = is_array($capitulo) ? $capitulo : [];

                return [
                    'nombre' => trim((string) ($capitulo['nombre'] ?? '')),
                    'numero' => filled($capitulo['numero'] ?? null)
                        ? trim((string) $capitulo['numero'])
                        : null,
                    'grupos' => collect($capitulo['grupos'] ?? [])
                        ->map(function (mixed $grupo): array {
                            $grupo = is_array($grupo) ? $grupo : [];

                            return [
                                'nombre' => trim((string) ($grupo['nombre'] ?? '')),
                                'actividades' => collect($grupo['actividades'] ?? [])
                                    ->map(fn (mixed $actividad): array => $this->normalizarActividadInforme($actividad))
                                    ->filter(fn (array $actividad): bool => $actividad['descripcion'] !== '')
                                    ->values()
                                    ->all(),
                            ];
                        })
                        ->filter(fn (array $grupo): bool => $grupo['nombre'] !== '' || $grupo['actividades'] !== [])
                        ->values()
                        ->all(),
                ];
            })
            ->filter(fn (array $capitulo): bool => $capitulo['nombre'] !== '' || $capitulo['grupos'] !== [])
            ->values()
            ->all();
    }

    /**
     * Totales del informe mensual, sumando las columnas que llena el usuario.
     *
     * @return array{
     *     actividades: int,
     *     cumplidas: int,
     *     incumplidas: int,
     *     suspendidas: int,
     *     pospuestas: int,
     *     pendientes_ejecutar: int,
     *     pendientes_reportar: int,
     *     tareas_extraplanes: int
     * }
     */
    public function totalesInformeMensual(): array
    {
        $totales = [
            'actividades' => 0,
            'cumplidas' => 0,
            'incumplidas' => 0,
            'suspendidas' => 0,
            'pospuestas' => 0,
            'pendientes_ejecutar' => 0,
            'pendientes_reportar' => 0,
            'tareas_extraplanes' => 0,
        ];

        foreach ($this->informeMensual() as $capitulo) {
            foreach ($capitulo['grupos'] as $grupo) {
                foreach ($grupo['actividades'] as $actividad) {
                    $totales['actividades']++;
                    $totales['cumplidas'] += $actividad['cumplidas'];
                    $totales['incumplidas'] += $actividad['incumplidas'];
                    $totales['suspendidas'] += $actividad['suspendidas'];
                    $totales['pospuestas'] += $actividad['pospuestas'];
                    $totales['pendientes_ejecutar'] += $actividad['pendientes_ejecutar'];
                    $totales['pendientes_reportar'] += $actividad['pendientes_reportar'];
                    $totales['tareas_extraplanes'] += $actividad['tareas_extraplanes'];
                }
            }
        }

        return $totales;
    }

    /**
     * @return array{
     *     numero: string|null,
     *     descripcion: string,
     *     dias: string|null,
     *     cumplidas: int,
     *     incumplidas: int,
     *     suspendidas: int,
     *     pospuestas: int,
     *     pendientes_ejecutar: int,
     *     pendientes_reportar: int,
     *     tareas_extraplanes: int,
     *     oace_area: string|null,
     *     hora: string|null,
     *     lugar: string|null,
     *     dirige: string|null,
     *     participantes: string|null
     * }
     */
    private function normalizarActividadInforme(mixed $actividad): array
    {
        $actividad = is_array($actividad) ? $actividad : [];

        $texto = fn (string $clave): ?string => filled($actividad[$clave] ?? null)
            ? trim((string) $actividad[$clave])
            : null;

        $entero = fn (string $clave): int => max(0, (int) ($actividad[$clave] ?? 0));

        return [
            'numero' => $texto('numero'),
            'descripcion' => trim((string) ($actividad['descripcion'] ?? '')),
            'dias' => $texto('dias'),
            'cumplidas' => $entero('cumplidas'),
            'incumplidas' => $entero('incumplidas'),
            'suspendidas' => $entero('suspendidas'),
            'pospuestas' => $entero('pospuestas'),
            'pendientes_ejecutar' => $entero('pendientes_ejecutar'),
            'pendientes_reportar' => $entero('pendientes_reportar'),
            'tareas_extraplanes' => $entero('tareas_extraplanes'),
            'oace_area' => $texto('oace_area'),
            'hora' => $texto('hora'),
            'lugar' => $texto('lugar'),
            'dirige' => $texto('dirige'),
            'participantes' => $texto('participantes'),
        ];
    }

    /**
     * Tareas principales del mes. Reúne las tareas importadas del documento
     * (objetivos de tipo tarea) con las capturadas manualmente en el plan,
     * sin repetir descripciones. Cada tarea conserva su lineamiento.
     *
     * @return list<array{descripcion: string, lineamiento: string|null}>
     */
    public function tareasPrincipales(): array
    {
        $objetivos = $this->relationLoaded('objetivos')
            ? $this->objetivos
            : $this->objetivos()->get();

        $tareas = $objetivos
            ->where('tipo', Objetivo::TIPO_TAREA)
            ->map(fn (Objetivo $objetivo): array => [
                'descripcion' => trim((string) $objetivo->descripcion),
                'lineamiento' => filled($objetivo->lineamiento)
                    ? trim((string) $objetivo->lineamiento)
                    : null,
            ]);

        $manuales = collect($this->tareas_principales ?? [])
            ->map(function (mixed $tarea): ?array {
                if (is_string($tarea)) {
                    return $this->separarLineamiento($tarea);
                }

                if (is_array($tarea)) {
                    $descripcion = trim((string) ($tarea['descripcion'] ?? ''));

                    if ($descripcion === '') {
                        return null;
                    }

                    return [
                        'descripcion' => $descripcion,
                        'lineamiento' => filled($tarea['lineamiento'] ?? null)
                            ? trim((string) $tarea['lineamiento'])
                            : null,
                    ];
                }

                return null;
            })
            ->filter();

        return $tareas
            ->concat($manuales)
            ->filter(fn (array $tarea): bool => $tarea['descripcion'] !== '')
            ->unique(fn (array $tarea): string => mb_strtolower($tarea['descripcion']))
            ->values()
            ->all();
    }

    /**
     * Separa el lineamiento cuando viene escrito dentro del texto de la tarea,
     * como en los planes antiguos: "Tarea (Lineamiento: 6)".
     *
     * @return array{descripcion: string, lineamiento: string|null}
     */
    private function separarLineamiento(string $texto): array
    {
        $texto = trim($texto);

        if (preg_match('/\s*\(\s*lineamiento\s*[:：]\s*(?<lineamiento>.*?)\s*\)\s*$/iu', $texto, $matches) === 1
            || preg_match('/\s+lineamiento\s*[:：]\s*(?<lineamiento>.*)$/iu', $texto, $matches) === 1) {
            $descripcion = trim((string) preg_replace(
                '/\s*\(?\s*lineamiento\s*[:：].*$/iu',
                '',
                $texto,
            ));
            $lineamiento = trim((string) ($matches['lineamiento'] ?? ''), " \t()");

            return [
                'descripcion' => $descripcion !== '' ? $descripcion : $texto,
                'lineamiento' => $lineamiento !== '' ? $lineamiento : null,
            ];
        }

        return ['descripcion' => $texto, 'lineamiento' => null];
    }

    /**
     * Valoración cuantitativa del reporte de cumplimiento, calculada a partir
     * de las actividades registradas en el mes.
     *
     * @return array{
     *     planificadas: int,
     *     cumplidas: int,
     *     incumplidas: int,
     *     suspendidas: int,
     *     pospuestas: int,
     *     pendientes: int,
     *     nuevas: int,
     *     porcentaje: float
     * }
     */
    public function totalesCumplimiento(): array
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->get();

        $totales = [
            'planificadas' => 0,
            'cumplidas' => 0,
            'incumplidas' => 0,
            'suspendidas' => 0,
            'pospuestas' => 0,
            'pendientes' => 0,
            'nuevas' => 0,
            'porcentaje' => 0.0,
        ];

        foreach ($items as $item) {
            // Las tareas nuevas (extraplan) se informan aparte y no forman
            // parte del total de tareas planificadas.
            if ($item->es_nueva) {
                $totales['nuevas']++;

                continue;
            }

            $totales['planificadas']++;

            match ($item->estado) {
                PlanItem::ESTADO_CUMPLIDA => $totales['cumplidas']++,
                PlanItem::ESTADO_INCUMPLIDA => $totales['incumplidas']++,
                PlanItem::ESTADO_SUSPENDIDA => $totales['suspendidas']++,
                PlanItem::ESTADO_POSPUESTA => $totales['pospuestas']++,
                default => $totales['pendientes']++,
            };
        }

        $totales['porcentaje'] = $totales['planificadas'] > 0
            ? round(($totales['cumplidas'] / $totales['planificadas']) * 100, 1)
            : 0.0;

        return $totales;
    }
}
