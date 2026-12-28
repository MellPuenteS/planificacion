<?php

namespace App\Services;

use App\Models\ActividadCandidata;
use App\Models\Chumano\Area;
use App\Models\DocumentoPlanificacion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class StoreActivityCandidates
{
    private const INSERT_CHUNK_SIZE = 500;

    /**
     * Las filas se construyen en memoria y se guardan con inserciones masivas
     * agrupadas en bloques: una inserción por fila con firstOrCreate genera un
     * savepoint por fila y agota la memoria compartida de PostgreSQL cuando el
     * plan trae miles de filas.
     *
     * @param  list<array<string, mixed>>  $activities
     */
    public function store(DocumentoPlanificacion $document, array $activities): int
    {
        $areas = Area::query()->with('aliases:id,area_id,alias')->get(['id', 'name'])->all();
        $selectedAreaIds = array_map('strval', $document->area_filter_ids ?? []);
        $hasAreaFilter = $selectedAreaIds !== [];
        $allowedAreaIds = $hasAreaFilter ? Area::idsWithDescendants($selectedAreaIds) : [];
        $filterKeywords = $this->filterKeywords($document);
        $filterColumn = $this->filterColumn($document);
        $duplicateHashes = $document->excluir_duplicadas ? $this->duplicatedHashes($document, $activities) : [];

        $rowsByHash = [];
        $occurrencesByHash = [];
        $hashByRoute = [];
        $parentRouteByHash = [];

        foreach ($activities as $activity) {
            if ($filterKeywords !== []) {
                // Con varias palabras (separadas por comas) la actividad se
                // selecciona si menciona cualquiera de ellas, en su propio
                // texto o en el de sus ancestros (regla 3.2).
                $matchesKeyword = false;
                $matchesDirect = false;

                foreach ($filterKeywords as $keyword) {
                    if ($this->matchesFilterKeyword($activity, $keyword, $filterColumn)) {
                        $matchesKeyword = true;
                    }

                    if ($this->matchesDirectFilterKeyword($activity, $keyword, $filterColumn)) {
                        $matchesDirect = true;
                    }
                }

                $activity['entity_detected'] = $matchesKeyword;
                $activity['selected'] = $matchesKeyword;
                $activity['selection'] = $matchesKeyword
                    ? ($matchesDirect ? 'auto' : 'por_padre')
                    : 'no';
            } else {
                $activity['entity_detected'] = true;
                $activity['selected'] = false;
                $activity['selection'] = 'no';
            }

            $department = trim($activity['department']);
            $matchedArea = $this->matchArea($department, $areas);
            $startDate = $this->normalizeDate($activity['start_date']);
            $endDate = $this->normalizeDate($activity['end_date']);
            $period = $this->normalizePeriod($activity['period']);

            if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
                throw new RuntimeException('La IA detectó una fecha final anterior a la fecha inicial.');
            }

            $hash = $this->contentHash($document->anio, $activity);
            $exclusionReason = $this->exclusionReason(
                $document,
                $activity,
                $period,
                $startDate,
                $endDate,
                $matchedArea,
                $hasAreaFilter,
                $allowedAreaIds,
                $hash,
                $duplicateHashes,
            );

            if (isset($rowsByHash[$hash])) {
                continue;
            }

            $rowsByHash[$hash] = [
                'documento_planificacion_id' => $document->id,
                'contenido_hash' => $hash,
                'objetivo' => trim($activity['objective']),
                'actividad' => trim($activity['activity']),
                'responsable' => $this->truncate($this->nullableText($activity['responsible']), 255),
                'departamento' => $this->truncate($this->nullableText($department), 255),
                'categoria' => $this->truncate($activity['category'], 32),
                'es_estrategica' => (bool) $activity['is_strategic'],
                'periodo' => $period,
                'fecha_inicio' => $startDate?->toDateString(),
                'fecha_fin' => $endDate?->toDateString(),
                'indicador' => $this->truncate($this->nullableText($activity['indicator']), 255),
                'recursos' => $this->nullableText($activity['resources']),
                'observaciones' => $this->nullableText($activity['observations']),
                'texto_fuente' => $this->nullableText($activity['source_excerpt']),
                'area_id' => $matchedArea?->id,
                'grupo' => $this->nullableText($activity['group'] ?? ''),
                'subgrupo' => $this->nullableText($activity['subgroup'] ?? ''),
                'numero_fuente' => $this->truncate($this->nullableText($activity['source_number'] ?? ''), 32),
                'actividad_padre' => $this->nullableText($activity['parent_activity'] ?? ''),
                'lugar_fuente' => $this->truncate($this->nullableText($activity['place'] ?? ''), 255),
                'entidad_detectada' => (bool) $activity['entity_detected'],
                'seleccionada' => (bool) $activity['selected'],
                'estado' => $exclusionReason === null
                    ? ActividadCandidata::ESTADO_PENDIENTE
                    : ActividadCandidata::ESTADO_EXCLUIDA,
                'motivo_exclusion' => $exclusionReason,
                'parent_id' => null,
                'nivel' => $this->truncate($activity['level'] ?? null, 32),
                'tipo' => $this->truncate($activity['node_type'] ?? $activity['category'] ?? null, 32),
                'ruta' => $this->truncate($this->nullableText($activity['route'] ?? ''), 512),
                'orden' => $activity['order'] ?? $activity['source_row'] ?? null,
                'fila_fuente' => $activity['source_row'] ?? null,
                'hora_inicio' => $this->nullableText($activity['time_start'] ?? ''),
                'hora_fin' => $this->nullableText($activity['time_end'] ?? ''),
                'dirige_texto' => $this->nullableText($activity['leader'] ?? ''),
                'participantes_texto' => $this->nullableText($activity['participants'] ?? ''),
                'coincide_filtro' => (bool) $activity['entity_detected'],
                'seleccion' => $this->truncate($activity['selection'] ?? 'no', 16),
                'alertas_importacion' => json_encode($activity['import_warnings'] ?? []),
                'datos_fuente' => isset($activity['source_data'])
                    ? json_encode($activity['source_data'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
                    : null,
            ];

            if (is_string($activity['route'] ?? null)) {
                $hashByRoute[$activity['route']] = $hash;
            }

            $parentRouteByHash[$hash] = is_string($activity['parent_route'] ?? null)
                ? $activity['parent_route']
                : null;

            $occurrencesByHash[$hash] = $activity['occurrences'] ?? [];
        }

        // Política de confidencialidad: cuando el documento se marcó como
        // «guardar solo coincidencias» y hay palabra de filtro, se descarta
        // todo lo que no sea una coincidencia o un ancestro necesario para
        // conservar la estructura del árbol. Lo descartado nunca llega a la
        // base de datos.
        if ($document->guardar_solo_coincidencias && $filterKeywords !== []) {
            [$rowsByHash, $occurrencesByHash, $hashByRoute, $parentRouteByHash] = $this->retainOnlyMatching(
                $rowsByHash,
                $occurrencesByHash,
                $hashByRoute,
                $parentRouteByHash,
            );
        }

        return DB::transaction(function () use ($document, $rowsByHash, $occurrencesByHash, $hashByRoute, $parentRouteByHash): int {
            $existingHashes = array_fill_keys(
                DB::table('actividades_candidatas')
                    ->where('documento_planificacion_id', $document->id)
                    ->pluck('contenido_hash')
                    ->all(),
                true,
            );

            $newRows = [];

            foreach ($rowsByHash as $hash => $row) {
                if (isset($existingHashes[$hash])) {
                    continue;
                }

                $row['created_at'] = now();
                $row['updated_at'] = now();
                $newRows[] = $row;
            }

            foreach (array_chunk($newRows, self::INSERT_CHUNK_SIZE) as $chunk) {
                DB::table('actividades_candidatas')->insert($chunk);
            }

            $idByHash = DB::table('actividades_candidatas')
                ->where('documento_planificacion_id', $document->id)
                ->pluck('id', 'contenido_hash')
                ->all();

            foreach ($rowsByHash as $hash => $row) {
                $parentRoute = $parentRouteByHash[$hash] ?? null;
                $parentHash = is_string($parentRoute) && $parentRoute !== ''
                    ? ($hashByRoute[$parentRoute] ?? null)
                    : null;
                $parentId = $parentHash !== null ? ($idByHash[$parentHash] ?? null) : null;

                if ($parentId === null || $parentId === $idByHash[$hash]) {
                    continue;
                }

                DB::table('actividades_candidatas')
                    ->where('id', $idByHash[$hash])
                    ->update(['parent_id' => $parentId]);
            }

            $occurrenceRows = [];

            foreach ($occurrencesByHash as $hash => $occurrences) {
                $candidataId = $idByHash[$hash] ?? null;

                if ($candidataId === null) {
                    continue;
                }

                foreach ($occurrences as $occurrence) {
                    $occurrenceRows[] = [
                        'actividad_candidata_id' => $candidataId,
                        'mes' => (int) $occurrence['month'],
                        'dia_inicio' => (int) $occurrence['day_start'],
                        'dia_fin' => (int) ($occurrence['day_end'] ?? $occurrence['day_start']),
                        'texto_original' => $occurrence['original_text'],
                        'orden' => (int) $occurrence['order'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            foreach (array_chunk($occurrenceRows, self::INSERT_CHUNK_SIZE) as $chunk) {
                DB::table('candidata_ocurrencias')->insertOrIgnore($chunk);
            }

            return count($newRows);
        });
    }

    /**
     * Política de confidencialidad: conserva únicamente las filas que
     * coinciden con el filtro y los capítulos/grupos necesarios para
     * mantener la estructura del árbol. El contenido descartado no se
     * registra en ningún log porque el plan de CUPET es confidencial.
     *
     * @param  array<string, array<string, mixed>>  $rowsByHash
     * @param  array<string, list<array<string, mixed>>>  $occurrencesByHash
     * @param  array<string, string>  $hashByRoute
     * @param  array<string, string|null>  $parentRouteByHash
     * @return array{0: array<string, array<string, mixed>>, 1: array<string, list<array<string, mixed>>>, 2: array<string, string>, 3: array<string, string|null>}
     */
    private function retainOnlyMatching(
        array $rowsByHash,
        array $occurrencesByHash,
        array $hashByRoute,
        array $parentRouteByHash,
    ): array {
        $keep = [];
        $pending = [];

        foreach ($rowsByHash as $hash => $row) {
            if (($row['seleccionada'] ?? false) || ($row['coincide_filtro'] ?? false)) {
                $keep[$hash] = true;
                $pending[] = $hash;
            }
        }

        // Los ancestros (capítulo y grupo) se conservan para que el árbol
        // tenga sentido, aunque su propio texto no mencione la palabra clave.
        while ($pending !== []) {
            $hash = array_pop($pending);
            $parentRoute = $parentRouteByHash[$hash] ?? null;

            if (! is_string($parentRoute) || $parentRoute === '') {
                continue;
            }

            $parentHash = $hashByRoute[$parentRoute] ?? null;

            if ($parentHash === null || isset($keep[$parentHash])) {
                continue;
            }

            $keep[$parentHash] = true;
            $pending[] = $parentHash;
        }

        return [
            array_intersect_key($rowsByHash, $keep),
            array_intersect_key($occurrencesByHash, $keep),
            // $hashByRoute está indexado por ruta, así que se filtra por su
            // valor (el hash) y no por la clave.
            array_filter($hashByRoute, static fn (string $hash): bool => isset($keep[$hash])),
            array_intersect_key($parentRouteByHash, $keep),
        ];
    }

    private function truncate(?string $value, int $max): ?string
    {
        if ($value === null) {
            return null;
        }

        if (mb_strlen($value) <= $max) {
            return $value;
        }

        // Nunca se registra el texto original: el plan es confidencial.
        \Log::warning('Valor truncado en actividades_candidatas', [
            'max' => $max,
            'longitud_original' => mb_strlen($value),
        ]);

        return mb_substr($value, 0, $max);
    }

    /**
     * @param  list<Area>  $areas
     */
    private function matchArea(string $department, array $areas): ?Area
    {
        $normalizedDepartment = $this->normalizeText($department);
        $matchedArea = null;
        $matchedNameLength = 0;

        if ($normalizedDepartment === '') {
            return null;
        }

        foreach ($areas as $area) {
            foreach ($this->areaNames($area) as $areaName) {
                $normalizedArea = $this->normalizeText($areaName);

                if (
                    $normalizedArea !== ''
                    && $this->textMatches($normalizedDepartment, $normalizedArea)
                    && mb_strlen($normalizedArea) > $matchedNameLength
                ) {
                    $matchedArea = $area;
                    $matchedNameLength = mb_strlen($normalizedArea);
                }
            }
        }

        return $matchedArea;
    }

    /**
     * @return list<string>
     */
    private function areaNames(Area $area): array
    {
        return array_values(array_filter([
            (string) $area->name,
            ...$area->aliases->pluck('alias')->all(),
        ], static fn (mixed $name): bool => is_string($name) && trim($name) !== ''));
    }

    private function textMatches(string $haystack, string $needle): bool
    {
        return $haystack === $needle
            || str_contains($haystack, $needle)
            || str_contains($needle, $haystack)
            || str_contains($this->compactText($haystack), $this->compactText($needle))
            || str_contains($this->compactText($needle), $this->compactText($haystack));
    }

    /**
     * @param  array<string, mixed>  $activity
     * @param  list<string>  $allowedAreaIds
     * @param  array<string, true>  $duplicateHashes
     */
    private function exclusionReason(
        DocumentoPlanificacion $document,
        array $activity,
        ?string $period,
        ?CarbonImmutable $startDate,
        ?CarbonImmutable $endDate,
        ?Area $matchedArea,
        bool $hasAreaFilter,
        array $allowedAreaIds,
        string $hash,
        array $duplicateHashes,
    ): ?string {
        if ($activity['category'] === 'note') {
            return 'Contenido informativo, no es una actividad ni una tarea.';
        }

        if (! ($activity['entity_detected'] ?? true)) {
            $keywords = $this->filterKeywords($document);

            if ($keywords === []) {
                return 'No coincide con la palabra clave indicada.';
            }

            $keywordList = implode('», «', $keywords);

            return count($keywords) === 1
                ? "No se encontró la palabra clave «{$keywordList}» en el contenido."
                : "No se encontró ninguna de las palabras clave «{$keywordList}» en el contenido.";
        }

        if ($document->solo_estrategicas && ! $activity['is_strategic']) {
            return 'La actividad no fue clasificada como estratégica.';
        }

        if ($period !== null && (int) substr($period, 0, 4) !== $document->anio) {
            return 'El período detectado no corresponde al año seleccionado.';
        }

        if ($period === null && $startDate !== null && $endDate !== null) {
            if ($endDate->year < $document->anio || $startDate->year > $document->anio) {
                return 'Las fechas detectadas están fuera del año seleccionado.';
            }
        } elseif ($period === null && $startDate !== null && $startDate->year !== $document->anio) {
            return 'La fecha detectada está fuera del año seleccionado.';
        } elseif ($period === null && $endDate !== null && $endDate->year !== $document->anio) {
            return 'La fecha detectada está fuera del año seleccionado.';
        }

        if ($hasAreaFilter && (
            $matchedArea === null
            || ! in_array((string) $matchedArea->id, $allowedAreaIds, true)
        )) {
            return 'El departamento detectado no coincide con las áreas seleccionadas.';
        }

        if (isset($duplicateHashes[$hash])) {
            return 'Actividad repetida detectada en otro documento.';
        }

        return null;
    }

    /**
     * Palabras de filtro separadas por comas: se admiten varias y una
     * actividad se selecciona si menciona cualquiera de ellas. Cada palabra
     * puede contener espacios («hermanos diaz, marytierra»).
     *
     * @return list<string>
     */
    private function filterKeywords(DocumentoPlanificacion $document): array
    {
        $raw = trim((string) ($document->palabra_filtro ?? ''));

        if ($raw === '') {
            return [];
        }

        $keywords = preg_split('/[\r\n,;]+/', $raw) ?: [];

        return array_values(array_unique(array_filter(array_map(
            static fn (string $keyword): string => trim($keyword),
            $keywords,
        ))));
    }

    /**
     * Columna elegida para buscar la palabra de filtro. Null significa
     * buscar en todas las columnas, que es el comportamiento histórico.
     */
    private function filterColumn(DocumentoPlanificacion $document): ?string
    {
        $column = trim((string) ($document->columna_filtro ?? ''));

        if ($column === '' || $column === SearchCandidatesInColumn::TODAS) {
            return null;
        }

        return isset(SearchCandidatesInColumn::CAMPOS_POR_COLUMNA[$column])
            ? $column
            : null;
    }

    /**
     * Busca en bloque los hashes que ya existen en otros documentos, en lugar
     * de lanzar una consulta exists() por cada fila del archivo.
     *
     * @param  list<array<string, mixed>>  $activities
     * @return array<string, true>
     */
    private function duplicatedHashes(DocumentoPlanificacion $document, array $activities): array
    {
        $hashes = [];

        foreach ($activities as $activity) {
            $hashes[$this->contentHash($document->anio, $activity)] = true;
        }

        $duplicates = [];

        foreach (array_chunk(array_keys($hashes), self::INSERT_CHUNK_SIZE) as $chunk) {
            $found = DB::table('actividades_candidatas')
                ->where('documento_planificacion_id', '<>', $document->id)
                ->whereIn('contenido_hash', $chunk)
                ->pluck('contenido_hash')
                ->all();

            foreach ($found as $hash) {
                $duplicates[$hash] = true;
            }
        }

        return $duplicates;
    }

    private function normalizeDate(string $value): ?CarbonImmutable
    {
        if ($value === '') {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new RuntimeException("La IA devolvió una fecha no válida: {$value}");
        }

        return $date;
    }

    private function normalizePeriod(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            throw new RuntimeException("La IA devolvió un período no válido: {$value}");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $activity
     */
    private function contentHash(int $year, array $activity): string
    {
        $parts = [
            $year,
            $this->normalizeText($activity['objective']),
            $this->normalizeText($activity['activity']),
            $this->normalizeText($activity['department']),
            $this->normalizeText($activity['group'] ?? ''),
            $this->normalizeText($activity['subgroup'] ?? ''),
            $this->normalizeText($activity['source_number'] ?? ''),
            $this->normalizeText($activity['parent_activity'] ?? ''),
            $this->normalizeText($activity['place'] ?? ''),
            $this->normalizeText($activity['route'] ?? ''),
        ];

        return hash('sha256', implode('|', $parts));
    }

    private function normalizeText(string $value): string
    {
        return Str::of($value)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->squish()
            ->toString();
    }

    /**
     * @param  array<string, mixed>  $activity
     */
    private function matchesFilterKeyword(array $activity, string $keyword, ?string $column = null): bool
    {
        $normalizedKeyword = $this->normalizeText($keyword);

        if ($normalizedKeyword === '') {
            return false;
        }

        $searchableFields = $column !== null
            ? (SearchCandidatesInColumn::CAMPOS_POR_COLUMNA[$column] ?? [])
            : [
                'objective',
                'activity',
                'responsible',
                'department',
                'indicator',
                'resources',
                'observations',
                'source_excerpt',
                'group',
                'subgroup',
                'parent_activity',
                'place',
                'leader',
                'participants',
                'search_context',
            ];

        $searchText = collect($searchableFields)
            ->map(fn (string $field): string => is_string($activity[$field] ?? null) ? $activity[$field] : '')
            ->implode(' ');
        $normalizedText = $this->normalizeText($searchText);

        return str_contains($normalizedText, $normalizedKeyword)
            || str_contains($this->compactText($normalizedText), $this->compactText($normalizedKeyword));
    }

    private function compactText(string $value): string
    {
        return str_replace(' ', '', $value);
    }

    /**
     * @param  array<string, mixed>  $activity
     */
    private function matchesDirectFilterKeyword(array $activity, string $keyword, ?string $column = null): bool
    {
        if ($column !== null) {
            // Con una columna elegida no se hereda el contexto del padre: se
            // busca exactamente en el campo de la fila actual.
            return $this->matchesFilterKeyword($activity, $keyword, $column);
        }

        if (isset($activity['level'])) {
            $activity = array_intersect_key($activity, array_flip([
                'activity',
                'responsible',
                'department',
                'indicator',
                'resources',
                'observations',
                'place',
                'leader',
                'participants',
            ]));
        } else {
            unset($activity['search_context']);
        }

        return $this->matchesFilterKeyword($activity, $keyword);
    }

    private function nullableText(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
