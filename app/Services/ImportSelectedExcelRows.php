<?php

namespace App\Services;

use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImportSelectedExcelRows
{
    private const MAX_ROWS_PER_BATCH = 500;

    private const MAX_PAYLOAD_BYTES = 2_000_000;

    public function __construct(
        private readonly StructuredActivityParser $parser,
        private readonly StoreActivityCandidates $candidateStore,
        private readonly GenerateAnnualGeneralPlan $planGenerator,
        private readonly PurgeDocumentoPlanificacion $purger,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     copiadas: int,
     *     revisadas: int,
     *     omitidas: int,
     *     filas_revision: list<array{hoja: string, fila: int, capitulo: string|null, grupo: string|null, actividad: string, motivo: string}>,
     *     filas_omitidas: list<array{hoja: string, fila: int, capitulo: string|null, grupo: string|null, actividad: string, motivo: string}>
     * }
     */
    public function import(PlanTrabajo $plan, User $actor, array $payload): array
    {
        abort_unless($actor->hasRole('administrador'), 403);

        if ($plan->tipo !== PlanTrabajo::TIPO_GENERAL) {
            abort(404);
        }

        $validated = Validator::make($payload, [
            'sheet' => ['required', 'string', 'max:31'],
            'headers' => ['required', 'array', 'max:512'],
            'headers.*' => ['present', 'string', 'max:255'],
            'has_header' => ['required', 'boolean'],
            'activity_column' => ['required', 'integer', 'min:0', 'max:511'],
            'number_column' => ['nullable', 'integer', 'min:0', 'max:511'],
            'search_text' => ['nullable', 'string', 'max:255'],
            'filter_model' => ['sometimes', 'array', 'max:24'],
            'filter_model.*' => ['array'],
            'filter_model.*.filterType' => ['nullable', 'string', 'in:text'],
            'filter_model.*.type' => ['nullable', 'string', 'in:contains,notContains,equals,notEqual,startsWith,endsWith,blank,notBlank'],
            'filter_model.*.filter' => ['nullable', 'string', 'max:255'],
            'filter_model.*.operator' => ['nullable', 'string', 'in:AND,OR'],
            'filter_model.*.conditions' => ['nullable', 'array', 'max:2'],
            'filter_model.*.conditions.*.type' => ['required_with:filter_model.*.conditions', 'string', 'in:contains,notContains,equals,notEqual,startsWith,endsWith,blank,notBlank'],
            'filter_model.*.conditions.*.filter' => ['nullable', 'string', 'max:255'],
            'filter_columns' => ['sometimes', 'array', 'max:24'],
            'filter_columns.*' => ['present', 'nullable', 'integer', 'min:0', 'max:511'],
            'rows' => ['required', 'array', 'min:1', 'max:'.self::MAX_ROWS_PER_BATCH],
            'rows.*.source_row' => ['required', 'integer', 'min:1'],
            'rows.*.node_id' => ['present', 'nullable', 'integer', 'min:1'],
            'rows.*.cells' => ['required', 'array', 'max:512'],
            'rows.*.cells.*' => ['present', 'string', 'max:32767'],
            'rows.*.selected' => ['sometimes', 'boolean'],
        ])->validate();

        $selectedSourceRows = array_values(array_map(
            static fn (array $row): int => (int) $row['source_row'],
            array_filter($validated['rows'], static fn (array $row): bool => $row['selected'] ?? true),
        ));

        if ($selectedSourceRows === []) {
            throw ValidationException::withMessages([
                'rows' => 'Selecciona al menos una actividad para añadir al plan.',
            ]);
        }

        foreach ($validated['rows'] as $row) {
            if (($row['node_id'] ?? null) === null
                && ($row['selected'] ?? true)
                && ! $this->matchesSelectedFilters(
                    $row['cells'],
                    (int) $validated['activity_column'],
                    (string) ($validated['search_text'] ?? ''),
                    $validated['filter_model'] ?? [],
                    $validated['filter_columns'] ?? [],
                )) {
                throw ValidationException::withMessages([
                    'rows' => 'Las actividades sin capítulo o grupo solo se pueden añadir si coinciden con la búsqueda o los filtros activos.',
                ]);
            }
        }

        if (strlen(json_encode($validated, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) > self::MAX_PAYLOAD_BYTES) {
            throw ValidationException::withMessages([
                'rows' => 'El lote seleccionado es demasiado grande. Reduce la selección e inténtalo de nuevo.',
            ]);
        }

        if (($validated['number_column'] ?? null) !== null
            && (int) $validated['number_column'] === (int) $validated['activity_column']) {
            throw ValidationException::withMessages([
                'activity_column' => 'La columna de actividad debe ser distinta de la columna de número.',
            ]);
        }

        return DB::transaction(function () use ($plan, $actor, $validated, $selectedSourceRows): array {
            app(EnsurePlanEstructura::class)->ensure($plan);

            $rowsByNode = [];

            foreach ($validated['rows'] as $row) {
                if ($row['node_id'] === null) {
                    $rowsByNode['unassigned'] ??= [
                        'node' => null,
                        'chapter' => null,
                        'rows' => [],
                    ];
                    $rowsByNode['unassigned']['rows'][] = $row;

                    continue;
                }

                $node = EstructuraPlanAnualNodo::query()
                    ->activos()
                    ->availableForPlan($plan)
                    ->with('parent.parent')
                    ->find($row['node_id']);

                if (! $node instanceof EstructuraPlanAnualNodo
                    || ! in_array($node->nivel, [
                        EstructuraPlanAnualNodo::NIVEL_GRUPO,
                        EstructuraPlanAnualNodo::NIVEL_SUBGRUPO,
                    ], true)) {
                    throw ValidationException::withMessages([
                        'rows' => 'No se pudo asociar una de las filas a un grupo o subgrupo del plan.',
                    ]);
                }

                $chapter = $node->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO
                    ? $node->parent
                    : $node->parent?->parent;

                if (! $chapter instanceof EstructuraPlanAnualNodo
                    || $chapter->nivel !== EstructuraPlanAnualNodo::NIVEL_CAPITULO
                    || ! $plan->actividades()->where('estructura_nodo_id', $node->id)->exists()) {
                    throw ValidationException::withMessages([
                        'rows' => 'El grupo o subgrupo seleccionado no pertenece a la estructura activa del plan.',
                    ]);
                }

                $rowsByNode[$node->id] ??= [
                    'node' => $node,
                    'chapter' => $chapter,
                    'rows' => [],
                ];
                $rowsByNode[$node->id]['rows'][] = $row;
            }

            $activities = [];
            $unassignedActivityIndexes = [];

            foreach ($rowsByNode as $nodeGroup) {
                /** @var EstructuraPlanAnualNodo|null $node */
                $node = $nodeGroup['node'];
                /** @var EstructuraPlanAnualNodo|null $chapter */
                $chapter = $nodeGroup['chapter'];
                $rows = $nodeGroup['rows'];
                usort($rows, static fn (array $first, array $second): int => (int) $first['source_row'] <=> (int) $second['source_row']);
                $parsedRows = $this->parseSelectedRows($validated, $rows, $chapter, $node, $plan->anio);

                foreach ($rows as $row) {
                    $parsed = $parsedRows[(int) $row['source_row']] ?? null;

                    if ($parsed === null) {
                        continue;
                    }

                    $groupName = null;
                    $subgroup = null;

                    if ($node instanceof EstructuraPlanAnualNodo && $chapter instanceof EstructuraPlanAnualNodo) {
                        $groupName = $node->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO
                            ? $node->nombre
                            : $node->parent?->nombre;
                        $subgroup = $node->nivel === EstructuraPlanAnualNodo::NIVEL_SUBGRUPO
                            ? $node->nombre
                            : null;

                        $parsed['objective'] = $chapter->nombre;
                        $parsed['group'] = $chapter->nombre;
                        $parsed['subgroup'] = $node->nombre;
                        $parsed['search_context'] = implode(' ', array_filter([
                            $chapter->nombre,
                            $groupName,
                            $subgroup,
                        ]));
                        $parsed['source_excerpt'] = implode("\n", array_filter([
                            $parsed['source_excerpt'] ?? '',
                            "Capítulo: {$chapter->nombre}",
                            $groupName !== null ? "Grupo: {$groupName}" : null,
                            $subgroup !== null ? "Subgrupo: {$subgroup}" : null,
                        ]));
                        $routePrefix = sprintf('excel/%d/', $node->id);
                        $parsed['parent_route'] = is_string($parsed['parent_route'] ?? null)
                            ? $routePrefix.$parsed['parent_route']
                            : null;
                        $parsed['route'] = $routePrefix.($parsed['route'] ?? sprintf('fila-%d', $row['source_row']));
                    } else {
                        $parsed['objective'] = '';
                        $parsed['group'] = '';
                        $parsed['subgroup'] = '';
                        $parsed['search_context'] = '';
                    }

                    $parsed['source_data'] = [
                        'sheet' => $validated['sheet'],
                        'row_number' => (int) $row['source_row'],
                        'headers' => array_values($validated['headers']),
                        'cells' => array_values($row['cells']),
                        'selected' => (bool) ($row['selected'] ?? true),
                        'target_node_id' => $node?->id,
                        'chapter' => $chapter?->nombre,
                        'group' => $groupName,
                        'subgroup' => $subgroup,
                    ];
                    $activityIndex = count($activities);
                    $activities[] = $parsed;

                    if ($node === null) {
                        $unassignedActivityIndexes[] = $activityIndex;
                    }
                }
            }

            if ($activities === []) {
                $details = $this->resultDetails($plan, null, $validated, $activities, $selectedSourceRows);

                return [
                    'copiadas' => 0,
                    'revisadas' => count($details['filas_revision']),
                    'omitidas' => count($details['filas_omitidas']),
                    ...$details,
                ];
            }

            if ($unassignedActivityIndexes !== []) {
                usort(
                    $unassignedActivityIndexes,
                    static fn (int $first, int $second): int => (int) $activities[$first]['source_row']
                        <=> (int) $activities[$second]['source_row'],
                );

                $firstChapterOrder = $plan->actividades()
                    ->whereNull('parent_id')
                    ->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)
                    ->min('orden');
                $firstUnassignedOrder = $plan->actividades()
                    ->whereNull('parent_id')
                    ->whereNull('estructura_nodo_id')
                    ->whereNull('capitulo')
                    ->whereNull('grupo')
                    ->min('orden');
                $existingTopLevelOrders = array_filter(
                    [$firstChapterOrder, $firstUnassignedOrder],
                    static fn (mixed $order): bool => $order !== null,
                );
                $firstOrder = $existingTopLevelOrders === []
                    ? 0
                    : min(array_map('intval', $existingTopLevelOrders));
                $nextOrder = $firstOrder - count($unassignedActivityIndexes);

                foreach ($unassignedActivityIndexes as $activityIndex) {
                    $activities[$activityIndex]['order'] = $nextOrder++;
                }
            }

            $document = DocumentoPlanificacion::query()->create([
                'subido_por' => $actor->id,
                'nombre' => 'Selección temporal de Excel',
                'archivo_path' => '',
                'disco' => 'local',
                'mime_type' => 'application/x-browser-selected-rows',
                'file_size' => 0,
                'anio' => $plan->anio,
                'excluir_duplicadas' => false,
                'guardar_solo_coincidencias' => false,
                'eliminar_archivo_origen' => true,
                'efimero' => true,
                'expira_en' => now()->addMinutes(DocumentoPlanificacion::MINUTOS_MAXIMOS_PROCESANDO),
                'estado' => DocumentoPlanificacion::ESTADO_REVISION,
                'filas_leidas' => count($activities),
            ]);

            $this->candidateStore->store($document, $activities);

            $pendingCandidates = $document->actividadesCandidatas()
                ->where('estado', ActividadCandidata::ESTADO_PENDIENTE)
                ->whereIn('fila_fuente', $selectedSourceRows);

            $pendingCount = (clone $pendingCandidates)->count();

            if ($pendingCount === 0) {
                $details = $this->resultDetails($plan, $document, $validated, $activities, $selectedSourceRows);
                $this->purger->purge($document);

                return [
                    'copiadas' => 0,
                    'revisadas' => count($details['filas_revision']),
                    'omitidas' => count($details['filas_omitidas']),
                    ...$details,
                ];
            }

            $pendingCandidates->update([
                'estado' => ActividadCandidata::ESTADO_APROBADA,
                'seleccionada' => true,
                'revisado_por' => $actor->id,
                'revisado_en' => now(),
            ]);

            $this->planGenerator->generate($document, $actor, $plan);
            $summary = $this->planGenerator->ultimoResumen;
            $details = $this->resultDetails($plan, $document, $validated, $activities, $selectedSourceRows);
            $this->purger->purge($document);

            return [
                'copiadas' => $summary['copiadas'],
                'revisadas' => count($details['filas_revision']),
                'omitidas' => count($details['filas_omitidas']),
                ...$details,
            ];
        });
    }

    /**
     * Captura el resultado por fila antes de destruir la importación temporal.
     *
     * @param  array<string, mixed>  $validated
     * @param  list<array<string, mixed>>  $activities
     * @param  list<int>  $selectedSourceRows
     * @return array{
     *     filas_revision: list<array{hoja: string, fila: int, capitulo: string|null, grupo: string|null, actividad: string, motivo: string}>,
     *     filas_omitidas: list<array{hoja: string, fila: int, capitulo: string|null, grupo: string|null, actividad: string, motivo: string}>
     * }
     */
    private function resultDetails(
        PlanTrabajo $plan,
        ?DocumentoPlanificacion $document,
        array $validated,
        array $activities,
        array $selectedSourceRows,
    ): array {
        $candidatesBySourceRow = $document instanceof DocumentoPlanificacion
            ? $document->actividadesCandidatas()
                ->whereIn('fila_fuente', $selectedSourceRows)
                ->get([
                    'fila_fuente',
                    'actividad',
                    'categoria',
                    'estado',
                    'revision_nota',
                    'motivo_exclusion',
                    'datos_fuente',
                ])
                ->keyBy('fila_fuente')
            : collect();
        $activitiesBySourceRow = collect($activities)
            ->keyBy(static fn (array $activity): int => (int) ($activity['source_row'] ?? 0));
        $rowsBySourceRow = collect($validated['rows'])
            ->filter(static fn (array $row): bool => $row['selected'] ?? true)
            ->keyBy(static fn (array $row): int => (int) $row['source_row']);
        $nodeIds = $rowsBySourceRow
            ->pluck('node_id')
            ->filter()
            ->unique()
            ->values();
        $nodesById = $nodeIds->isNotEmpty()
            ? EstructuraPlanAnualNodo::query()
                ->availableForPlan($plan)
                ->with('parent.parent')
                ->whereIn('id', $nodeIds)
                ->get()
                ->keyBy('id')
            : collect();
        $activityColumn = (int) $validated['activity_column'];
        $reviewRows = [];
        $omittedRows = [];

        foreach ($selectedSourceRows as $sourceRow) {
            $candidate = $candidatesBySourceRow->get($sourceRow);
            $parsedActivity = $activitiesBySourceRow->get($sourceRow);
            $sourceRowData = $candidate?->datos_fuente ?? $parsedActivity['source_data'] ?? [];
            $inputRow = $rowsBySourceRow->get($sourceRow);
            $node = $nodesById->get($inputRow['node_id'] ?? null);
            $chapter = $node instanceof EstructuraPlanAnualNodo
                ? ($node->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO
                    ? $node->parent
                    : $node->parent?->parent)
                : null;
            $group = $node instanceof EstructuraPlanAnualNodo
                ? ($node->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO
                    ? $node
                    : $node->parent)
                : null;
            $activityText = trim((string) (
                $candidate?->actividad
                ?? $parsedActivity['activity']
                ?? $inputRow['cells'][$activityColumn]
                ?? ''
            ));

            if ($candidate?->estado === ActividadCandidata::ESTADO_GENERADA) {
                continue;
            }

            $detail = [
                'hoja' => (string) $validated['sheet'],
                'fila' => $sourceRow,
                'capitulo' => filled($sourceRowData['chapter'] ?? null)
                    ? (string) $sourceRowData['chapter']
                    : $chapter?->nombre,
                'grupo' => filled($sourceRowData['group'] ?? null)
                    ? (string) $sourceRowData['group']
                    : $group?->nombre,
                'actividad' => $activityText,
            ];

            if ($candidate?->estado === ActividadCandidata::ESTADO_REVISION) {
                $reviewRows[] = [
                    ...$detail,
                    'motivo' => $candidate->revision_nota
                        ?: 'La actividad ya existe en el plan y no se duplicó.',
                ];

                continue;
            }

            if ($candidate?->estado === ActividadCandidata::ESTADO_EXCLUIDA
                && filled($candidate->motivo_exclusion)) {
                $reason = $candidate->motivo_exclusion;
            } elseif ($candidate !== null
                && ! in_array($candidate->categoria, ['activity', 'task'], true)) {
                $reason = 'La fila se reconoció como estructura y no como actividad importable.';
            } elseif ($candidate === null && $parsedActivity !== null) {
                $reason = 'La actividad se repite en el Excel; se conservó la primera aparición.';
            } elseif ($parsedActivity === null) {
                $reason = 'No se pudo interpretar la fila como una actividad válida.';
            } else {
                $reason = 'No se pudo incorporar la actividad al plan. Revisa su estructura y los datos de la fila.';
            }

            $omittedRows[] = [
                ...$detail,
                'motivo' => (string) $reason,
            ];
        }

        return [
            'filas_revision' => $reviewRows,
            'filas_omitidas' => $omittedRows,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<array{source_row: int, node_id: int, cells: list<string>}>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function parseSelectedRows(
        array $payload,
        array $rows,
        ?EstructuraPlanAnualNodo $chapter,
        ?EstructuraPlanAnualNodo $node,
        int $year,
    ): array {
        $activityColumn = (int) $payload['activity_column'];
        $rowsWithActivities = array_filter(
            $rows,
            static fn (array $row): bool => trim((string) ($row['cells'][$activityColumn] ?? '')) !== '',
        );

        if ($rowsWithActivities === []) {
            return [];
        }

        $baseWidth = max(array_merge(
            [count($payload['headers']), $activityColumn + 1, 18],
            array_map(static fn (array $row): int => count($row['cells']), $rows),
        ));
        $numberColumn = ($payload['number_column'] ?? null) !== null
            ? (int) $payload['number_column']
            : ($activityColumn === 0 ? $baseWidth : 0);
        $monthColumn = max($baseWidth, $numberColumn + 1);
        $auxiliaryColumn = $monthColumn + 1;
        $width = $auxiliaryColumn + 1;
        $headers = $payload['has_header']
            ? array_pad(array_values($payload['headers']), $width, '')
            : array_fill(0, $width, '');

        foreach ($headers as $index => $header) {
            $normalizedHeader = Str::of($header)
                ->ascii()
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', ' ')
                ->squish()
                ->toString();

            if ($index !== $activityColumn
                && in_array($normalizedHeader, ['actividad', 'actividades', 'tarea', 'tareas'], true)) {
                $headers[$index] = 'Columna de origen '.($index + 1);
            }

            if ($index !== $numberColumn
                && in_array($normalizedHeader, ['no', 'numero', 'numero de orden'], true)) {
                $headers[$index] = 'Columna de origen '.($index + 1);
            }
        }

        $headers[$numberColumn] = 'No';
        $headers[$activityColumn] = 'Actividades';
        $headers[$monthColumn] = 'Enero';
        $headers[$auxiliaryColumn] = 'Columna auxiliar';

        $spreadsheetRows = [
            [
                'sheet' => $payload['sheet'],
                'row_number' => 1,
                'cells' => $headers,
            ],
        ];

        if ($chapter instanceof EstructuraPlanAnualNodo && $node instanceof EstructuraPlanAnualNodo) {
            $chapterCells = array_fill(0, $width, '');
            $chapterCells[$activityColumn] = $chapter->nombre;

            $nodeCells = array_fill(0, $width, '');
            $nodeCells[$activityColumn] = $node->nombre;

            $spreadsheetRows[] = [
                'sheet' => $payload['sheet'],
                'row_number' => 2,
                'cells' => $chapterCells,
                'style' => ['bold' => true, 'font_size' => 16, 'fill' => null],
            ];
            $spreadsheetRows[] = [
                'sheet' => $payload['sheet'],
                'row_number' => 3,
                'cells' => $nodeCells,
                'style' => ['bold' => false, 'font_size' => 12, 'fill' => null],
            ];
        }

        foreach ($rowsWithActivities as $row) {
            $cells = array_pad(array_values($row['cells']), $width, '');
            $cells[$auxiliaryColumn] = 'fila seleccionada';
            $spreadsheetRows[] = [
                'sheet' => $payload['sheet'],
                'row_number' => (int) $row['source_row'],
                'cells' => $cells,
            ];
        }

        $parsedRows = [];

        foreach ($this->parser->parseSpreadsheet($spreadsheetRows, $year) as $activity) {
            if (in_array($activity['category'], ['activity', 'task'], true)) {
                $parsedRows[(int) $activity['source_row']] = $activity;
            }
        }

        return $parsedRows;
    }

    /**
     * Unmapped activities are importable only when they match the active
     * global search and every active column filter.
     *
     * @param  list<string>  $cells
     * @param  array<string, array<string, mixed>>  $filterModel
     * @param  array<string, int|null>  $filterColumns
     */
    private function matchesSelectedFilters(
        array $cells,
        int $activityColumn,
        string $searchText,
        array $filterModel,
        array $filterColumns,
    ): bool {
        $terms = preg_split('/\s+/u', $this->normalizeSearchText($searchText), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $searchColumnIndexes = array_values(array_filter($filterColumns, 'is_int'));

        if ($searchColumnIndexes === []) {
            $searchColumnIndexes = [$activityColumn];
        }

        if ($terms !== []) {
            $searchableValues = array_map(
                fn (int $index): string => $this->normalizeSearchText($cells[$index] ?? ''),
                $searchColumnIndexes,
            );

            foreach ($terms as $term) {
                if (! collect($searchableValues)->contains(
                    static fn (string $value): bool => str_contains($value, $term),
                )) {
                    return false;
                }
            }
        }

        foreach ($filterModel as $column => $model) {
            $sourceIndex = $filterColumns[$column] ?? null;
            $value = is_int($sourceIndex) ? ($cells[$sourceIndex] ?? '') : '';

            if (! $this->matchesTextFilterModel($value, $model)) {
                return false;
            }
        }

        return $terms !== [] || $filterModel !== [];
    }

    /**
     * @param  array<string, mixed>  $model
     */
    private function matchesTextFilterModel(string $value, array $model): bool
    {
        $conditions = $model['conditions'] ?? null;
        $conditions = is_array($conditions) && $conditions !== [] ? $conditions : [$model];
        $matches = [];

        foreach ($conditions as $condition) {
            $type = $condition['type'] ?? null;
            $filter = $this->normalizeSearchText((string) ($condition['filter'] ?? ''));
            $normalizedValue = $this->normalizeSearchText($value);

            $matches[] = match ($type) {
                'contains' => str_contains($normalizedValue, $filter),
                'notContains' => ! str_contains($normalizedValue, $filter),
                'equals' => $normalizedValue === $filter,
                'notEqual' => $normalizedValue !== $filter,
                'startsWith' => str_starts_with($normalizedValue, $filter),
                'endsWith' => str_ends_with($normalizedValue, $filter),
                'blank' => trim($value) === '',
                'notBlank' => trim($value) !== '',
                default => false,
            };
        }

        if (($model['operator'] ?? 'AND') === 'OR') {
            return in_array(true, $matches, true);
        }

        return ! in_array(false, $matches, true);
    }

    private function normalizeSearchText(string $value): string
    {
        return (string) Str::of($value)
            ->ascii()
            ->lower()
            ->replaceMatches('/\s+/u', ' ')
            ->trim();
    }
}
