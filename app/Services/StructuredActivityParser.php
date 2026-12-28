<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Support\Str;
use RuntimeException;

class StructuredActivityParser
{
    private const FIELD_ALIASES = [
        'objective' => ['objetivo', 'objetivos', 'objetivo estrategico'],
        'activity' => ['actividad', 'actividades', 'tarea', 'tareas'],
        'responsible' => ['responsable', 'responsables'],
        'department' => ['departamento', 'area', 'unidad'],
        'date' => ['fecha', 'fecha de cumplimiento', 'periodo', 'periodo de cumplimiento', 'mes'],
        'indicator' => ['indicador', 'indicadores'],
        'resources' => ['recurso', 'recursos'],
        'observations' => ['observacion', 'observaciones'],
        'note' => ['nota', 'notas'],
        'strategic' => ['estrategica', 'estrategico', 'es estrategica', 'es estrategico'],
        'category' => ['categoria', 'tipo'],
    ];

    /**
     * @return list<array{
     *     category: string,
     *     objective: string,
     *     activity: string,
     *     responsible: string,
     *     department: string,
     *     period: string,
     *     start_date: string,
     *     end_date: string,
     *     indicator: string,
     *     resources: string,
     *     observations: string,
     *     is_strategic: bool,
     *     source_excerpt: string
     * }>
     */
    public function parse(string $content, int $year): array
    {
        $lines = preg_split('/\R/u', $content) ?: [];
        $activities = [];
        $context = ['objective' => '', 'responsible' => '', 'department' => ''];
        $current = null;
        $sourceLines = [];
        $tableHeaders = null;

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $cells = str_contains($line, '|')
                ? array_map('trim', explode('|', $line))
                : (preg_split('/\s{2,}/u', $line) ?: [$line]);

            if (count($cells) > 1) {
                if ($this->isTableSeparator($cells)) {
                    continue;
                }

                $headers = $this->tableHeaderMap($cells);

                if ($headers !== null) {
                    $this->storeCurrent($activities, $current, $sourceLines, $year);
                    $tableHeaders = $headers;

                    continue;
                }

                if ($tableHeaders !== null) {
                    $row = $this->tableActivity($cells, $tableHeaders, $year);

                    if ($row !== null) {
                        $activities[] = $row;
                    }

                    continue;
                }
            } else {
                $tableHeaders = null;
            }

            [$field, $value] = $this->labeledValue($line);

            if ($field === 'activity') {
                $this->storeCurrent($activities, $current, $sourceLines, $year);
                $current = $this->emptyActivity($value, $context, $this->activityCategory($line));
                $sourceLines = [$line];

                continue;
            }

            if ($field === 'objective') {
                if ($current !== null) {
                    $current['objective'] = $value;
                    $sourceLines[] = $line;
                } else {
                    $context['objective'] = $value;
                }

                continue;
            }

            if (preg_match('/^objetivo estrategico(?: \d+)?$/', $this->normalize($line)) === 1
                && $current === null) {
                $context['objective'] = $line;

                continue;
            }

            if ($field !== null && $current !== null) {
                $this->applyField($current, $field, $value);
                $sourceLines[] = $line;

                continue;
            }

            if ($field === 'responsible' && $current === null) {
                $context['responsible'] = $value;

                continue;
            }

            if ($field === 'department' && $current === null) {
                $context['department'] = $value;
            } elseif ($current !== null && $this->looksLikeContinuation($line)) {
                $current['activity'] = trim($current['activity'].' '.$line);
                $sourceLines[] = $line;
            }
        }

        $this->storeCurrent($activities, $current, $sourceLines, $year);

        if ($activities === []) {
            throw new RuntimeException('No se encontraron actividades. Use filas con columnas reconocibles o campos como “Actividad:”, “Responsable:” y “Fecha:”.');
        }

        return $activities;
    }

    /**
     * @param  list<array{sheet: string, row_number: int, cells: list<string>}>  $rows
     * @return list<array<string, mixed>>
     */
    public function parseSpreadsheet(array $rows, int $year): array
    {
        $activities = [];
        $currentSheet = null;
        $columnsBySheet = [];
        $chapter = null;
        $chapterRoute = null;
        $group = null;
        $groupRoute = null;
        $parentActivities = [];
        $routeCounts = [];
        $previousHeading = null;
        $activitiesSinceHeading = true;

        foreach ($rows as $row) {
            if ($currentSheet !== $row['sheet']) {
                $currentSheet = $row['sheet'];
                $columnsBySheet[$currentSheet] = $this->defaultSpreadsheetColumns();
                $chapter = null;
                $chapterRoute = null;
                $group = null;
                $groupRoute = null;
                $parentActivities = [];
                $previousHeading = null;
                $activitiesSinceHeading = true;
            }

            $headerColumns = $this->spreadsheetColumns($row['cells']);

            if ($headerColumns !== null) {
                $columnsBySheet[$currentSheet] = $headerColumns;

                continue;
            }

            $columns = $columnsBySheet[$currentSheet];
            $number = trim($row['cells'][$columns['number']] ?? '');
            $activity = trim($row['cells'][$columns['activity']] ?? '');
            $isNumberedActivity = preg_match('/^\d+(?:\.\d+)*$/', $number) === 1;
            $hasDataOutsideLabels = false;

            foreach ($row['cells'] as $index => $cell) {
                if (trim($cell) !== ''
                    && ! in_array($index, [$columns['number'], $columns['activity'], ...$columns['ignored_columns']], true)) {
                    $hasDataOutsideLabels = true;

                    break;
                }
            }

            $isMergedHeading = (int) ($row['merged_span'] ?? 1) >= 3;

            if (! $isNumberedActivity && (! $hasDataOutsideLabels || $isMergedHeading)) {
                $heading = $activity !== '' ? $activity : $number;

                if ($heading === '') {
                    continue;
                }

                $headingStyle = $this->rowStyle($row);
                $isRomanHeading = preg_match('/^(?:[IVXLCDM]+\.|N\.)\s*/iu', $heading) === 1;
                $isChapter = $isRomanHeading;
                $level = $isChapter ? 'capitulo' : 'grupo';
                $parentRoute = $isChapter ? null : $chapterRoute;
                $warnings = [];

                if ($previousHeading !== null && ! $activitiesSinceHeading) {
                    $subordinate = $this->headingIsSubordinate($headingStyle, $previousHeading['style']);

                    if ($subordinate === true) {
                        $isChapter = false;

                        if ($previousHeading['level'] === 'capitulo') {
                            $level = 'grupo';
                            $parentRoute = $previousHeading['route'];
                        } else {
                            $level = 'a_confirmar';
                            $parentRoute = $previousHeading['route'];
                            $warnings[] = "«{$heading}» parece un subnivel de «{$previousHeading['heading']}»; revise el nivel.";
                        }
                    } elseif ($subordinate === false) {
                        $isChapter = $previousHeading['level'] === 'capitulo';
                        $level = $previousHeading['level'];
                        $parentRoute = $isChapter ? null : $previousHeading['parent_route'];
                    } elseif (! $isRomanHeading) {
                        $warnings[] = "No se pudo determinar si «{$heading}» es hermano o hijo de «{$previousHeading['heading']}»; revise el nivel.";
                    }
                }

                $category = $isChapter ? 'chapter' : 'group';
                $route = $this->spreadsheetRoute(
                    $parentRoute,
                    ($isChapter ? 'capitulo-' : 'grupo-').(Str::slug($heading) ?: 'sin-titulo'),
                    $currentSheet,
                    $routeCounts,
                );

                if (preg_match('/^\d+\.\s+\p{L}/u', $heading) === 1) {
                    $warnings[] = "No se pudo determinar si «{$heading}» es un capítulo o un grupo.";
                }

                $activities[] = [
                    'category' => $category,
                    'objective' => $isChapter ? $heading : ($chapter ?? ''),
                    'activity' => $heading,
                    'responsible' => '',
                    'department' => '',
                    'period' => '',
                    'start_date' => '',
                    'end_date' => '',
                    'indicator' => '',
                    'resources' => '',
                    'observations' => '',
                    'is_strategic' => false,
                    'source_excerpt' => "Fila {$row['row_number']}: {$heading}",
                    'group' => $isChapter ? $heading : ($chapter ?? ''),
                    'subgroup' => $isChapter ? '' : $heading,
                    'source_number' => null,
                    'parent_activity' => '',
                    'place' => '',
                    'leader' => '',
                    'participants' => '',
                    'time_start' => '',
                    'time_end' => '',
                    'occurrences' => [],
                    'parent_route' => $parentRoute,
                    'route' => $route,
                    'level' => $level,
                    'node_type' => $category,
                    'source_row' => $row['row_number'],
                    'search_context' => $isChapter ? '' : ($chapter ?? ''),
                    'import_warnings' => $warnings,
                ];

                if ($isChapter) {
                    $chapter = $heading;
                    $chapterRoute = $route;
                    $group = null;
                    $groupRoute = null;
                } else {
                    $group = $heading;
                    $groupRoute = $route;
                }

                $previousHeading = [
                    'heading' => $heading,
                    'level' => $level === 'a_confirmar' ? 'grupo' : $level,
                    'route' => $route,
                    'parent_route' => $parentRoute,
                    'style' => $headingStyle,
                ];
                $activitiesSinceHeading = false;
                $parentActivities = [];

                continue;
            }

            if ($activity === '') {
                continue;
            }

            $warnings = [];
            $occurrences = $this->spreadsheetOccurrences($row['cells'], $columns['month_columns'], $year, $warnings);
            $time = $this->spreadsheetTime($row['cells'][$columns['time']] ?? '');
            array_push($warnings, ...$time['warnings']);

            $place = trim($row['cells'][$columns['place']] ?? '');
            $leader = trim($row['cells'][$columns['leader']] ?? '');
            $participants = trim($row['cells'][$columns['participants']] ?? '');
            $sourceNumber = $isNumberedActivity ? $number : "S/N-{$row['row_number']}";
            $numberParts = $isNumberedActivity ? explode('.', $number) : [];
            $numberDepth = count($numberParts);
            $parentContext = null;

            while (count($numberParts) > 1) {
                array_pop($numberParts);
                $parentContext = $parentActivities[implode('.', $numberParts)] ?? null;

                if ($parentContext !== null) {
                    break;
                }
            }

            $parentActivity = $parentContext['activity'] ?? null;
            $effectivePlace = $place !== '' ? $place : ($parentContext['place'] ?? '');
            $parentRoute = $parentContext['route'] ?? $groupRoute ?? $chapterRoute;

            foreach (array_keys($parentActivities) as $knownNumber) {
                if ($isNumberedActivity && str_starts_with($knownNumber, "{$number}.")) {
                    unset($parentActivities[$knownNumber]);
                }
            }

            $level = $numberDepth > 1 ? 'subactividad' : 'actividad';
            $category = $level === 'subactividad' ? 'task' : 'activity';
            $routeSegment = $isNumberedActivity
                ? 'actividad-'.str_replace('.', '-', $sourceNumber)
                : 'sin-numero-fila-'.$row['row_number'];
            $route = $this->spreadsheetRoute($parentRoute, $routeSegment, $currentSheet, $routeCounts);
            $searchContext = implode(' ', array_filter([
                $chapter,
                $group,
                $parentContext['activity'] ?? '',
            ]));

            $activities[] = [
                'category' => $category,
                'objective' => $chapter ?? '',
                'activity' => $activity,
                'responsible' => '',
                'department' => '',
                'period' => '',
                'start_date' => '',
                'end_date' => '',
                'indicator' => '',
                'resources' => '',
                'observations' => '',
                'is_strategic' => false,
                'source_excerpt' => implode("\n", array_filter([
                    "Fila {$row['row_number']}: {$sourceNumber} - {$activity}",
                    $occurrences !== [] ? 'Ocurrencias detectadas: '.implode(', ', array_column($occurrences, 'original_text')) : null,
                    $time['start'] !== '' ? "Hora: {$time['start']}".($time['end'] !== '' ? " - {$time['end']}" : '') : null,
                    $effectivePlace !== '' ? "Lugar: {$effectivePlace}" : null,
                    $leader !== '' ? "Dirige: {$leader}" : null,
                    $participants !== '' ? "Participantes: {$participants}" : null,
                    $chapter !== null ? "Capítulo: {$chapter}" : null,
                    $group !== null ? "Grupo: {$group}" : null,
                    $parentActivity !== null ? "Actividad padre: {$parentActivity}" : null,
                ])),
                'group' => $chapter ?? '',
                'subgroup' => $group ?? '',
                'source_number' => $sourceNumber,
                'parent_activity' => $parentActivity ?? '',
                'place' => $effectivePlace,
                'leader' => $leader,
                'participants' => $participants,
                'time_start' => $time['start'],
                'time_end' => $time['end'],
                'occurrences' => $occurrences,
                'parent_route' => $parentRoute,
                'route' => $route,
                'level' => $level,
                'node_type' => $category,
                'source_row' => $row['row_number'],
                'search_context' => $searchContext,
                'import_warnings' => $warnings,
            ];
            $activitiesSinceHeading = true;

            if ($isNumberedActivity) {
                $parentActivities[$number] = [
                    'activity' => $activity,
                    'place' => $effectivePlace,
                    'route' => $route,
                ];
            }
        }

        if (! collect($activities)->contains(
            static fn (array $activity): bool => in_array($activity['category'], ['activity', 'task'], true),
        )) {
            throw new RuntimeException('No se encontraron filas de actividades en el XLSX.');
        }

        return $activities;
    }

    /**
     * @param  list<string>  $cells
     * @return array{number: int, activity: int, month_columns: array<int, int>, time: int, place: int, leader: int, participants: int, ignored_columns: list<int>}|null
     */
    private function spreadsheetColumns(array $cells): ?array
    {
        $columns = [];
        $monthColumns = [];
        $ignoredColumns = [];

        foreach ($cells as $index => $cell) {
            $label = $this->normalize($cell);
            $month = $this->spreadsheetMonth($label);

            if (in_array($label, ['no', 'numero', 'numero de orden'], true)) {
                $columns['number'] = $index;
            } elseif (in_array($label, ['actividad', 'actividades'], true)) {
                $columns['activity'] = $index;
            } elseif (in_array($label, ['id', 'identificador'], true)) {
                $ignoredColumns[] = $index;
            } elseif ($month !== null) {
                $monthColumns[$index] = $month;
            } elseif (in_array($label, ['hora', 'horario', 'hora de inicio'], true)) {
                $columns['time'] = $index;
            } elseif (in_array($label, ['lugar', 'lugar de realizacion'], true)) {
                $columns['place'] = $index;
            } elseif (in_array($label, ['dirige', 'dirigen'], true)) {
                $columns['leader'] = $index;
            } elseif (in_array($label, ['participante', 'participantes'], true)) {
                $columns['participants'] = $index;
            }
        }

        if (! isset($columns['number'], $columns['activity'])) {
            return null;
        }

        $firstMonthColumn = $columns['activity'] + 1;
        $monthColumns = $monthColumns !== []
            ? $monthColumns
            : array_combine(range($firstMonthColumn, $firstMonthColumn + 11), range(1, 12));
        $lastMonthColumn = max(array_keys($monthColumns));

        return [
            'number' => $columns['number'],
            'activity' => $columns['activity'],
            'month_columns' => $monthColumns,
            'time' => $columns['time'] ?? $lastMonthColumn + 1,
            'place' => $columns['place'] ?? $lastMonthColumn + 2,
            'leader' => $columns['leader'] ?? $lastMonthColumn + 3,
            'participants' => $columns['participants'] ?? $lastMonthColumn + 4,
            'ignored_columns' => $ignoredColumns,
        ];
    }

    /**
     * @return array{number: int, activity: int, month_columns: array<int, int>, time: int, place: int, leader: int, participants: int, ignored_columns: list<int>}
     */
    private function defaultSpreadsheetColumns(): array
    {
        return [
            'number' => 0,
            'activity' => 1,
            'month_columns' => array_combine(range(2, 13), range(1, 12)),
            'time' => 14,
            'place' => 15,
            'leader' => 16,
            'participants' => 17,
            'ignored_columns' => [],
        ];
    }

    /**
     * @param  array<int, int>  $monthColumns
     * @param  list<string>  $warnings
     * @return list<array{month: int, day_start: int, day_end: int|null, original_text: string, order: int}>
     */
    private function spreadsheetOccurrences(array $cells, array $monthColumns, int $year, array &$warnings): array
    {
        $occurrences = [];

        foreach ($monthColumns as $column => $month) {
            $cell = trim($cells[$column] ?? '');

            if ($cell === '') {
                continue;
            }

            $tokens = preg_split('/[,;·•]+|\s+y\s+/iu', $cell) ?: [];

            foreach ($tokens as $token) {
                $token = $this->cleanDayToken($token);

                if ($token === '') {
                    continue;
                }

                if (preg_match('/^(\d{1,2})(?:\s*[-–—]\s*(\d{1,2}))?$/u', $token, $matches) !== 1) {
                    $warnings[] = "No se pudo interpretar el día «{$token}» del mes {$month}.";

                    continue;
                }

                $dayStart = (int) $matches[1];
                $dayEnd = isset($matches[2]) ? (int) $matches[2] : null;

                if (! checkdate($month, $dayStart, $year)
                    || ($dayEnd !== null && (! checkdate($month, $dayEnd, $year) || $dayEnd < $dayStart))) {
                    $warnings[] = "El día «{$token}» no es válido para el mes {$month} del año {$year}.";

                    continue;
                }

                $occurrences[] = [
                    'month' => $month,
                    'day_start' => $dayStart,
                    'day_end' => $dayEnd,
                    'original_text' => $token,
                    'order' => count($occurrences),
                ];
            }
        }

        return $occurrences;
    }

    private function cleanDayToken(string $token): string
    {
        return (string) preg_replace('/^[^\d]+|[^\d]+$/u', '', trim($token));
    }

    private function spreadsheetMonth(string $label): ?int
    {
        return [
            'ene' => 1,
            'enero' => 1,
            'feb' => 2,
            'febrero' => 2,
            'mar' => 3,
            'marzo' => 3,
            'abr' => 4,
            'abril' => 4,
            'may' => 5,
            'mayo' => 5,
            'jun' => 6,
            'junio' => 6,
            'jul' => 7,
            'julio' => 7,
            'ago' => 8,
            'agosto' => 8,
            'sep' => 9,
            'sept' => 9,
            'septiembre' => 9,
            'set' => 9,
            'setiembre' => 9,
            'oct' => 10,
            'octubre' => 10,
            'nov' => 11,
            'noviembre' => 11,
            'dic' => 12,
            'diciembre' => 12,
        ][$label] ?? null;
    }

    private function cleanTimeToken(string $value): string
    {
        $value = trim($value);

        if ($value === '' || is_numeric($value)) {
            return $value;
        }

        return trim($value, " \t\n\r\0\x0B'\"`´.,:;");
    }

    /**
     * @return array{start: string, end: string, warnings: list<string>}
     */
    private function spreadsheetTime(string $value): array
    {
        $value = trim($value);

        if ($value === '') {
            return ['start' => '', 'end' => '', 'warnings' => []];
        }

        $value = str_replace(';', ':', $value);
        $parts = preg_split('/\s*[-–—]\s*/u', $value) ?: [];
        $start = $this->spreadsheetTimeValue($this->cleanTimeToken($parts[0] ?? ''));
        $end = isset($parts[1]) ? $this->spreadsheetTimeValue($this->cleanTimeToken($parts[1])) : null;
        $warnings = [];

        if ($start === null || (isset($parts[1]) && $end === null) || count($parts) > 2) {
            $warnings[] = "No se pudo interpretar la hora «{$value}».";
        }

        return [
            'start' => $start ?? '',
            'end' => $end ?? '',
            'warnings' => $warnings,
        ];
    }

    private function spreadsheetTimeValue(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value >= 0 && (float) $value < 1) {
            $minutes = (int) round((float) $value * 1440);

            return sprintf('%02d:%02d', intdiv($minutes % 1440, 60), $minutes % 60);
        }

        if (preg_match('/^(\d{1,2})(?:[:.](\d{2}))?(?::\d{2})?$/', $value, $matches) !== 1) {
            return null;
        }

        $hours = (int) $matches[1];
        $minutes = isset($matches[2]) ? (int) $matches[2] : 0;

        if ($hours > 23 || $minutes > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hours, $minutes);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{bold: bool, font_size: float|null, fill: string|null}|null
     */
    private function rowStyle(array $row): ?array
    {
        $style = $row['style'] ?? null;

        if (! is_array($style)) {
            return null;
        }

        return [
            'bold' => (bool) ($style['bold'] ?? false),
            'font_size' => isset($style['font_size']) ? (float) $style['font_size'] : null,
            'fill' => isset($style['fill']) && $style['fill'] !== '' ? (string) $style['fill'] : null,
        ];
    }

    /**
     * @param  array{bold: bool, font_size: float|null, fill: string|null}|null  $current
     * @param  array{bold: bool, font_size: float|null, fill: string|null}|null  $previous
     */
    private function headingIsSubordinate(?array $current, ?array $previous): ?bool
    {
        if ($current === null || $previous === null) {
            return null;
        }

        $signals = [];

        if ($previous['bold']) {
            $signals[] = ! $current['bold'];
        }

        if ($previous['font_size'] !== null
            && $current['font_size'] !== null
            && $current['font_size'] !== $previous['font_size']) {
            $signals[] = $current['font_size'] < $previous['font_size'];
        }

        if ($previous['fill'] !== null && $current['fill'] === null) {
            $signals[] = true;
        } elseif ($previous['fill'] === null && $current['fill'] !== null) {
            $signals[] = false;
        }

        if ($signals === [] || (in_array(true, $signals, true) && in_array(false, $signals, true))) {
            return null;
        }

        return $signals[0];
    }

    /**
     * @param  array<string, int>  $routeCounts
     */
    private function spreadsheetRoute(?string $parentRoute, string $segment, string $sheet, array &$routeCounts): string
    {
        $base = ($parentRoute ?? Str::slug($sheet)).'/'.$segment;
        $routeCounts[$base] = ($routeCounts[$base] ?? 0) + 1;

        return $routeCounts[$base] === 1 ? $base : "{$base}-{$routeCounts[$base]}";
    }

    /**
     * @param  list<array<string, mixed>>  $activities
     * @param  array<string, mixed>|null  $current
     * @param  list<string>  $sourceLines
     */
    private function storeCurrent(array &$activities, ?array &$current, array &$sourceLines, int $year): void
    {
        if ($current === null) {
            return;
        }

        if (trim($current['activity']) === '') {
            $current = null;
            $sourceLines = [];

            return;
        }

        $this->applyDate($current, $current['date_value'] ?? '', $year);
        unset($current['date_value']);
        $current['source_excerpt'] = mb_substr(implode("\n", $sourceLines), 0, 2000);
        $activities[] = $current;
        $current = null;
        $sourceLines = [];
    }

    /**
     * @param  array{objective: string, responsible: string, department: string}  $context
     * @return array<string, mixed>
     */
    private function emptyActivity(string $activity, array $context, string $category): array
    {
        return [
            'category' => $category,
            'objective' => $context['objective'],
            'activity' => trim($activity),
            'responsible' => $context['responsible'],
            'department' => $context['department'],
            'period' => '',
            'start_date' => '',
            'end_date' => '',
            'indicator' => '',
            'resources' => '',
            'observations' => '',
            'is_strategic' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $activity
     */
    private function applyField(array &$activity, string $field, string $value): void
    {
        if ($field === 'date') {
            $activity['date_value'] = $value;

            return;
        }

        if ($field === 'strategic') {
            $activity['is_strategic'] = in_array($this->normalize($value), ['si', 's', 'true', '1', 'yes'], true);

            return;
        }

        if ($field === 'category') {
            $activity['category'] = match ($this->normalize($value)) {
                'nota', 'note', 'informacion' => 'note',
                'tarea', 'task' => 'task',
                default => 'activity',
            };

            return;
        }

        if ($field === 'note') {
            $activity['category'] = 'note';
            $activity['observations'] = trim($value);

            return;
        }

        $property = match ($field) {
            'objective' => 'objective',
            'activity' => 'activity',
            'responsible' => 'responsible',
            'department' => 'department',
            'indicator' => 'indicator',
            'resources' => 'resources',
            'observations' => 'observations',
            default => null,
        };

        if ($property !== null) {
            $activity[$property] = trim($value);
        }
    }

    /**
     * @param  list<string>  $cells
     * @return array<int, string>|null
     */
    private function tableHeaderMap(array $cells): ?array
    {
        $headers = [];

        foreach ($cells as $index => $cell) {
            $field = $this->fieldForLabel($cell);

            if ($field !== null) {
                $headers[$index] = $field;
            }
        }

        return in_array('activity', $headers, true) ? $headers : null;
    }

    /**
     * @param  list<string>  $cells
     * @param  array<int, string>  $headers
     * @return array<string, mixed>|null
     */
    private function tableActivity(array $cells, array $headers, int $year): ?array
    {
        $activity = [
            'category' => 'activity',
            'objective' => '',
            'activity' => '',
            'responsible' => '',
            'department' => '',
            'period' => '',
            'start_date' => '',
            'end_date' => '',
            'indicator' => '',
            'resources' => '',
            'observations' => '',
            'is_strategic' => false,
        ];
        $source = [];

        foreach ($headers as $index => $field) {
            $value = $cells[$index] ?? '';

            if ($value === '') {
                continue;
            }

            $source[] = $value;
            $this->applyField($activity, $field, $value);
        }

        if (trim($activity['activity']) === '') {
            return null;
        }

        $this->applyDate($activity, $activity['date_value'] ?? '', $year);
        unset($activity['date_value']);
        $activity['source_excerpt'] = mb_substr(implode(' | ', $source), 0, 2000);

        return $activity;
    }

    private function applyDate(array &$activity, string $value, int $year): void
    {
        $value = trim($value);

        if ($value === '') {
            return;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) === 1) {
            $date = checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);

            if ($date) {
                $activity['period'] = "{$matches[1]}-{$matches[2]}";
                $activity['start_date'] = $value;
                $activity['end_date'] = $value;

                return;
            }
        }

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $matches) === 1
            && checkdate((int) $matches[2], (int) $matches[1], (int) $matches[3])) {
            $date = sprintf('%04d-%02d-%02d', $matches[3], $matches[2], $matches[1]);
            $activity['period'] = substr($date, 0, 7);
            $activity['start_date'] = $date;
            $activity['end_date'] = $date;

            return;
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', $value, $matches) === 1
            && (int) $matches[2] >= 1
            && (int) $matches[2] <= 12) {
            $activity['period'] = $value;

            return;
        }

        if (preg_match('/^\d{1,5}(?:\.\d+)?$/', $value) === 1) {
            $serialDate = (float) $value;
            $baseDate = new DateTimeImmutable('1899-12-30');

            if ($serialDate >= 1 && $serialDate <= 73050) {
                $date = $baseDate->modify('+'.(int) $serialDate.' days');

                if ($date !== false) {
                    $activity['period'] = $date->format('Y-m');
                    $activity['start_date'] = $date->format('Y-m-d');
                    $activity['end_date'] = $date->format('Y-m-d');

                    return;
                }
            }
        }

        if (preg_match('/^([[:alpha:]áéíóúñ]+)(?:\s+de)?[\s-]+(\d{4})$/iu', $value, $matches) === 1) {
            $month = $this->spanishMonth($this->normalize($matches[1]));
            $dateYear = (int) $matches[2];

            if ($month !== null) {
                $activity['period'] = sprintf('%04d-%02d', $dateYear, $month);

                return;
            }
        }

        if (preg_match('/^([[:alpha:]áéíóúñ]+)$/iu', $value) === 1) {
            $month = $this->spanishMonth($this->normalize($value));

            if ($month !== null) {
                $activity['period'] = sprintf('%04d-%02d', $year, $month);

                return;
            }
        }

        throw new RuntimeException("No se pudo interpretar la fecha “{$value}”. Use YYYY-MM, YYYY-MM-DD, DD/MM/YYYY o un mes en español.");
    }

    private function spanishMonth(string $month): ?int
    {
        return [
            'enero' => 1,
            'febrero' => 2,
            'marzo' => 3,
            'abril' => 4,
            'mayo' => 5,
            'junio' => 6,
            'julio' => 7,
            'agosto' => 8,
            'septiembre' => 9,
            'setiembre' => 9,
            'octubre' => 10,
            'noviembre' => 11,
            'diciembre' => 12,
        ][$month] ?? null;
    }

    /**
     * @param  list<string>  $cells
     */
    private function isTableSeparator(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== '' && preg_match('/^:?-{2,}:?$/', $cell) !== 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{0: string|null, 1: string}
     */
    private function labeledValue(string $line): array
    {
        if (preg_match('/^\s*(.+?)\s*:\s*(.*?)\s*$/u', $line, $matches) !== 1) {
            return [null, ''];
        }

        $field = $this->fieldForLabel($matches[1]);

        return [$field, trim($matches[2])];
    }

    private function fieldForLabel(string $label): ?string
    {
        $normalized = $this->normalize($label);

        foreach (self::FIELD_ALIASES as $field => $aliases) {
            if (in_array($normalized, $aliases, true)) {
                return $field;
            }
        }

        if (preg_match('/^objetivo estrategico \d+$/', $normalized) === 1) {
            return 'objective';
        }

        return null;
    }

    private function activityCategory(string $line): string
    {
        preg_match('/^\s*(.+?)\s*:/u', $line, $matches);

        return isset($matches[1]) && in_array($this->normalize($matches[1]), ['tarea', 'tareas'], true)
            ? 'task'
            : 'activity';
    }

    private function looksLikeContinuation(string $line): bool
    {
        return $this->fieldForLabel(strtok($line, ':') ?: '') === null;
    }

    private function normalize(string $value): string
    {
        return Str::of($value)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->squish()
            ->toString();
    }
}
