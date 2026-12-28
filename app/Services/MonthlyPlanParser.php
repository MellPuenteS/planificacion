<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class MonthlyPlanParser
{
    private const DAYS = [
        'lunes' => 1,
        'martes' => 2,
        'miercoles' => 3,
        'jueves' => 4,
        'viernes' => 5,
        'sabado' => 6,
        'domingo' => 7,
    ];

    private const MONTHS = [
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
    ];

    /**
     * @param  list<array{type: string, text?: string, rows?: list<list<array{text: string, colspan: int}>>}>  $blocks
     * @return array{
     *     mes: int,
     *     anio: int,
     *     aprobado_por: string|null,
     *     aprobado_por_cargo: string|null,
     *     elaborado_por: string|null,
     *     elaborado_por_cargo: string|null,
     *     tareas: list<array{descripcion: string, lineamiento: string|null}>,
     *     dias: list<array{fecha: string, etiqueta: string, titular: string|null, bloques: list<array{hora_inicio: string|null, hora_fin: string|null, descripcion: string}>}>,
     *     warnings: list<string>
     * }
     */
    public function parse(array $blocks, int $fallbackYear, ?int $fallbackMonth = null): array
    {
        $paragraphs = [];
        $tables = [];

        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === 'paragraph') {
                $text = trim($block['text'] ?? '');

                if ($text !== '') {
                    $paragraphs[] = $text;
                }
            } elseif (($block['type'] ?? null) === 'table') {
                $tables[] = $block['rows'] ?? [];
            }
        }

        $warnings = [];
        [$mes, $anio] = $this->titleMonthYear($paragraphs, $fallbackYear, $fallbackMonth, $warnings);
        [$aprobado, $aprobadoCargo] = $this->signature($paragraphs, 'aprobado');
        [$elaborado, $elaboradoCargo] = $this->signature($paragraphs, 'elabor');
        $tareas = $this->tasks($tables);
        $dias = $this->calendar($tables, $mes, $anio, $warnings);

        if ($tareas === []) {
            $warnings[] = 'No se encontraron tareas principales con lineamiento.';
        }

        if ($dias === []) {
            $warnings[] = 'No se encontró el calendario semanal con días y horas.';
        }

        return [
            'mes' => $mes,
            'anio' => $anio,
            'aprobado_por' => $aprobado,
            'aprobado_por_cargo' => $aprobadoCargo,
            'elaborado_por' => $elaborado,
            'elaborado_por_cargo' => $elaboradoCargo,
            'tareas' => $tareas,
            'dias' => $dias,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /**
     * @param  list<string>  $paragraphs
     * @param  list<string>  $warnings
     * @return array{0: int, 1: int}
     */
    private function titleMonthYear(array $paragraphs, int $fallbackYear, ?int $fallbackMonth, array &$warnings): array
    {
        foreach ($paragraphs as $paragraph) {
            if (preg_match('/PLAN DE TRABAJO INDIVIDUAL PARA EL MES DE\s+([[:alpha:]áéíóúñ]+)\s+DEL\s+(\d{4})/iu', $paragraph, $matches) === 1) {
                $month = self::MONTHS[$this->normalize($matches[1])] ?? null;

                if ($month !== null) {
                    return [$month, (int) $matches[2]];
                }
            }
        }

        $warnings[] = 'No se pudo leer el mes y el año del título; se usaron el año del documento y el mes indicado.';

        return [$fallbackMonth ?? (int) now()->format('n'), $fallbackYear];
    }

    /**
     * @param  list<string>  $paragraphs
     * @return array{0: string|null, 1: string|null}
     */
    private function signature(array $paragraphs, string $keyword): array
    {
        foreach ($paragraphs as $index => $paragraph) {
            $normalized = $this->normalize($paragraph);

            if (! str_starts_with($normalized, $keyword)) {
                continue;
            }

            $remainder = trim((string) preg_replace('/^[^:：]*[:：]?\s*/u', '', $paragraph), " \t-–—");
            $cargo = null;

            if ($remainder === '') {
                $remainder = trim($paragraphs[$index + 1] ?? '');
                $cargo = trim($paragraphs[$index + 2] ?? '');
            } else {
                $cargo = trim($paragraphs[$index + 1] ?? '');
            }

            if ($remainder === '') {
                continue;
            }

            if (preg_match('/^(?<nombre>.+?)\s*[,;]\s*(?<cargo>.+)$/u', $remainder, $matches) === 1) {
                return [trim($matches['nombre']), trim($matches['cargo'])];
            }

            return [$remainder, $cargo !== '' ? $cargo : null];
        }

        return [null, null];
    }

    /**
     * @param  list<list<list<array{text: string, colspan: int}>>>  $tables
     * @return list<array{descripcion: string, lineamiento: string|null}>
     */
    private function tasks(array $tables): array
    {
        $tasks = [];

        foreach ($tables as $rows) {
            if ($rows === []) {
                continue;
            }

            $headerMap = $this->taskHeader($rows[0]);
            $startRow = $headerMap === null ? 0 : 1;

            if ($headerMap === null) {
                if (count($rows[0]) < 2 || $this->hasDayNames($rows)) {
                    continue;
                }

                $headerMap = $this->taskColumnsWithoutHeader($rows);
            }

            for ($rowIndex = $startRow; $rowIndex < count($rows); $rowIndex++) {
                $row = $rows[$rowIndex];
                $description = trim($row[$headerMap['descripcion']]['text'] ?? '');
                $lineamiento = $headerMap['lineamiento'] !== null
                    ? trim($row[$headerMap['lineamiento']]['text'] ?? '')
                    : '';

                if ($description !== '') {
                    [$description, $lineamiento] = $this->splitLineamiento($description, $lineamiento);

                    $tasks[] = [
                        'descripcion' => $description,
                        'lineamiento' => $lineamiento !== '' ? $lineamiento : null,
                    ];
                }
            }
        }

        return $tasks;
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function splitLineamiento(string $description, ?string $lineamiento): array
    {
        if ($lineamiento !== null && trim($lineamiento) !== '') {
            return [$description, trim($lineamiento)];
        }

        if (preg_match('/\s*\(\s*lineamiento\s*[:：]\s*(?<lineamiento>.*?)\s*\)?\s*$/iu', $description, $matches) !== 1) {
            return [$description, null];
        }

        $clean = trim((string) preg_replace('/\s*\(\s*lineamiento\s*[:：].*$/iu', '', $description));
        $value = trim($matches['lineamiento'], " \t()");

        return [$clean !== '' ? $clean : $description, $value !== '' ? $value : null];
    }

    /**
     * @param  list<list<array{text: string, colspan: int}>>  $rows
     * @return array{descripcion: int, lineamiento: int|null}
     */
    private function taskColumnsWithoutHeader(array $rows): array
    {
        $firstCell = trim($rows[0][0]['text'] ?? '');

        if (preg_match('/^\d+(?:[.,]\d+)*\.?$/u', $firstCell) === 1) {
            return [
                'descripcion' => 1,
                'lineamiento' => count($rows[0]) >= 3 ? 2 : null,
            ];
        }

        return ['descripcion' => 0, 'lineamiento' => count($rows[0]) - 1];
    }

    /**
     * @param  list<array{text: string, colspan: int}>  $header
     * @return array{descripcion: int, lineamiento: int|null}|null
     */
    private function taskHeader(array $header): ?array
    {
        $description = null;
        $lineamiento = null;

        foreach ($header as $index => $cell) {
            $text = $this->normalize($cell['text'] ?? '');

            if ($description === null && (str_contains($text, 'tarea') || str_contains($text, 'actividad'))) {
                $description = $index;
            } elseif ($lineamiento === null && str_contains($text, 'lineamiento')) {
                $lineamiento = $index;
            }
        }

        return $description === null ? null : ['descripcion' => $description, 'lineamiento' => $lineamiento];
    }

    /**
     * @param  list<list<array{text: string, colspan: int}>>  $rows
     */
    private function hasDayNames(array $rows): bool
    {
        foreach ($rows as $row) {
            foreach ($row as $cell) {
                if ($this->dayLabelParts($cell['text'] ?? '') !== null) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  list<list<list<array{text: string, colspan: int}>>>  $tables
     * @param  list<string>  $warnings
     * @return list<array{fecha: string, etiqueta: string, titular: string|null, bloques: list<array{hora_inicio: string|null, hora_fin: string|null, descripcion: string}>}>
     */
    private function calendar(array $tables, int $month, int $year, array &$warnings): array
    {
        $days = [];

        foreach ($tables as $rows) {
            if (! $this->hasDayNames($rows)) {
                continue;
            }

            $rowCount = count($rows);

            for ($rowIndex = 0; $rowIndex < $rowCount; $rowIndex++) {
                $headers = [];

                foreach ($rows[$rowIndex] as $column => $cell) {
                    $parts = $this->dayLabelParts($cell['text'] ?? '');

                    if ($parts !== null) {
                        $headers[$column] = $parts;
                    }
                }

                if ($headers === []) {
                    continue;
                }

                $firstColumn = array_key_first($headers);
                $firstDay = $headers[$firstColumn][1];
                $daysByColumn = [];

                foreach ($headers as $column => [$weekday, $labelDay]) {
                    $daysByColumn[$column] = [$weekday, $firstDay + ($column - $firstColumn), $labelDay];
                }

                $end = $rowIndex + 1;

                while ($end < $rowCount && ! $this->rowHasDayLabels($rows[$end])) {
                    $end++;
                }

                $entries = [];

                for ($contentRow = $rowIndex + 1; $contentRow < $end; $contentRow++) {
                    foreach ($daysByColumn as $column => [, $dayOfMonth]) {
                        $cellText = $rows[$contentRow][$column]['text'] ?? '';

                        if (trim($cellText) === '') {
                            continue;
                        }

                        $entries[$dayOfMonth] ??= ['titular' => null, 'bloques' => []];

                        foreach (preg_split('/\R/u', $cellText) ?: [] as $line) {
                            $line = trim($line);

                            if ($line === '') {
                                continue;
                            }

                            $block = $this->blockLine($line, $warnings);

                            if ($block !== null) {
                                $entries[$dayOfMonth]['bloques'][] = $block;
                            } elseif ($entries[$dayOfMonth]['titular'] === null) {
                                $entries[$dayOfMonth]['titular'] = $line;
                            } else {
                                $entries[$dayOfMonth]['bloques'][] = [
                                    'hora_inicio' => null,
                                    'hora_fin' => null,
                                    'descripcion' => $line,
                                ];
                            }
                        }
                    }
                }

                foreach ($daysByColumn as $column => [$weekday, $dayOfMonth, $labelDay]) {
                    $dayLabel = trim($rows[$rowIndex][$column]['text'] ?? '');

                    if ($labelDay !== $dayOfMonth) {
                        $warnings[] = "El día «{$dayLabel}» no coincide con la secuencia del calendario; se usó el día {$dayOfMonth}.";
                    }

                    if (! checkdate($month, $dayOfMonth, $year)) {
                        $warnings[] = "No se pudo interpretar el día «{$dayLabel}» del calendario.";

                        continue;
                    }

                    $date = CarbonImmutable::create($year, $month, $dayOfMonth);

                    if ((int) $date->dayOfWeekIso !== $weekday) {
                        $warnings[] = "La fecha {$date->format('Y-m-d')} no corresponde al día indicado «{$dayLabel}» del calendario.";
                    }

                    $days[] = [
                        'fecha' => $date->format('Y-m-d'),
                        'etiqueta' => $dayLabel,
                        'titular' => $entries[$dayOfMonth]['titular'] ?? null,
                        'bloques' => $entries[$dayOfMonth]['bloques'] ?? [],
                    ];
                }

                $rowIndex = $end - 1;
            }
        }

        usort($days, static fn (array $a, array $b): int => strcmp($a['fecha'], $b['fecha']));

        return $days;
    }

    /**
     * @param  list<array{text: string, colspan: int}>  $row
     */
    private function rowHasDayLabels(array $row): bool
    {
        foreach ($row as $cell) {
            if ($this->dayLabelParts($cell['text'] ?? '') !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    private function dayLabelParts(string $text): ?array
    {
        $normalized = $this->normalize($text);

        foreach (self::DAYS as $day => $number) {
            if (preg_match('/\b'.$day.'\b/u', $normalized) !== 1) {
                continue;
            }

            if (preg_match('/\b(\d{1,2})\b/u', $normalized, $matches) !== 1) {
                return null;
            }

            $dayOfMonth = (int) $matches[1];

            if ($dayOfMonth < 1 || $dayOfMonth > 31) {
                return null;
            }

            return [$number, $dayOfMonth];
        }

        return null;
    }

    /**
     * @param  list<string>  $warnings
     * @return array{hora_inicio: string|null, hora_fin: string|null, descripcion: string}|null
     */
    private function blockLine(string $line, array &$warnings): ?array
    {
        $candidate = ltrim($line, " \t-–—");

        if (preg_match('/^(\d{1,2}(?:[:.]\d{2})?)\s*[-–—]\s*(\d{1,2}(?:[:.]\d{2})?)\s*(.*)$/u', $candidate, $matches) === 1) {
            $description = trim($matches[3]);

            if ($description === '') {
                return null;
            }

            return [
                'hora_inicio' => $this->timeValue($matches[1], $warnings),
                'hora_fin' => $this->timeValue($matches[2], $warnings),
                'descripcion' => $description,
            ];
        }

        if (preg_match('/^(-?\s*\d{1,2}(?:[:.]\d{2})?)\s+(.+)$/u', $candidate, $matches) === 1) {
            return [
                'hora_inicio' => $this->timeValue($matches[1], $warnings),
                'hora_fin' => null,
                'descripcion' => trim($matches[2]),
            ];
        }

        return null;
    }

    /**
     * @param  list<string>  $warnings
     */
    private function timeValue(string $value, array &$warnings): ?string
    {
        $value = str_replace('.', ':', trim($value));

        if (preg_match('/^(\d{1,2})(?::(\d{2}))?$/', $value, $matches) !== 1) {
            return null;
        }

        $hours = (int) $matches[1];
        $minutes = isset($matches[2]) ? (int) $matches[2] : 0;

        if ($hours > 23 || $minutes > 59) {
            return null;
        }

        if ($hours < 7) {
            $hours += 12;
            $warnings[] = "La hora «{$value}» es ambigua; se asumió formato de 12 horas con PM.";
        }

        return sprintf('%02d:%02d', $hours, $minutes);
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
