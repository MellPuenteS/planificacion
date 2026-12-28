<?php

namespace App\Services;

use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Búsqueda de coincidencias dentro del documento cargado, eligiendo la
 * columna que el usuario quiera (actividad, objetivo, grupo, responsable…).
 *
 * Reutiliza el criterio del resto del sistema: varios términos separados por
 * comas se unen con OR y la comparación ignora mayúsculas y acentos, de modo
 * que «refineria» encuentra «Refinería».
 */
class SearchCandidatesInColumn
{
    /**
     * Valor especial para buscar en todas las columnas, que es el
     * comportamiento histórico del filtro por palabra.
     */
    public const TODAS = 'todas';

    /**
     * Columnas sobre las que se puede buscar, tal como las ve el usuario.
     *
     * @var array<string, string>
     */
    public const COLUMNAS = [
        self::TODAS => 'Todas las columnas',
        'actividad' => 'Actividad o tarea',
        'objetivo' => 'Objetivo',
        'grupo' => 'Capítulo (grupo)',
        'subgrupo' => 'Grupo (subgrupo)',
        'responsable' => 'Responsable',
        'departamento' => 'Departamento',
        'lugar_fuente' => 'Lugar',
        'numero_fuente' => 'Número de origen',
        'periodo' => 'Período',
        'indicador' => 'Indicador',
        'recursos' => 'Recursos',
        'observaciones' => 'Observaciones',
        'dirige_texto' => 'Dirige',
        'participantes_texto' => 'Participantes',
        'actividad_padre' => 'Actividad padre',
        'hora_inicio' => 'Hora de inicio',
        'hora_fin' => 'Hora de fin',
        'texto_fuente' => 'Texto fuente',
    ];

    /**
     * Campos de la fila que corresponden a cada columna visible. Se usa para
     * buscar la palabra de filtro directamente en la columna elegida al
     * cargar el documento.
     *
     * @var array<string, list<string>>
     */
    public const CAMPOS_POR_COLUMNA = [
        'actividad' => ['activity'],
        'objetivo' => ['objective'],
        'grupo' => ['group'],
        'subgrupo' => ['subgroup'],
        'responsable' => ['responsible'],
        'departamento' => ['department'],
        'lugar_fuente' => ['place'],
        'numero_fuente' => ['source_number'],
        'periodo' => ['period'],
        'indicador' => ['indicator'],
        'recursos' => ['resources'],
        'observaciones' => ['observations'],
        'dirige_texto' => ['leader'],
        'participantes_texto' => ['participants'],
        'actividad_padre' => ['parent_activity'],
        'hora_inicio' => ['time_start'],
        'hora_fin' => ['time_end'],
        'texto_fuente' => ['source_excerpt'],
    ];

    /**
     * @return Collection<int, ActividadCandidata>
     */
    public function buscar(
        DocumentoPlanificacion $document,
        string $columna,
        string $termino,
        int $limite = 300,
    ): Collection {
        $query = $this->query($document, $columna, $termino);

        if ($query === null) {
            return new Collection;
        }

        return $query
            ->with(['parent', 'ocurrencias'])
            ->orderBy('orden')
            ->orderBy('id')
            ->limit($limite)
            ->get();
    }

    public function contar(DocumentoPlanificacion $document, string $columna, string $termino): int
    {
        $query = $this->query($document, $columna, $termino);

        return $query?->count() ?? 0;
    }

    /**
     * Identificadores de todas las coincidencias, sin el límite de la vista.
     * Se usa para marcar o migrar de una vez aunque la tabla solo muestre
     * las primeras.
     *
     * @return list<int>
     */
    public function ids(DocumentoPlanificacion $document, string $columna, string $termino): array
    {
        return $this->query($document, $columna, $termino)
            ?->pluck('id')
            ->all() ?? [];
    }

    /**
     * @return Builder<ActividadCandidata>|null
     */
    private function query(DocumentoPlanificacion $document, string $columna, string $termino): ?Builder
    {
        $columna = isset(self::COLUMNAS[$columna]) ? $columna : 'actividad';
        $terminos = CommaSeparatedTableSearch::terms($termino);

        if ($terminos === []) {
            return null;
        }

        $query = ActividadCandidata::query()
            ->where('documento_planificacion_id', $document->id);

        $columnas = $columna === self::TODAS
            ? array_values(array_diff(array_keys(self::COLUMNAS), [self::TODAS]))
            : [$columna];

        $query->where(function (Builder $query) use ($terminos, $columnas): void {
            foreach ($terminos as $indice => $termino) {
                $query->{$indice === 0 ? 'where' : 'orWhere'}(
                    function (Builder $query) use ($columnas, $termino): void {
                        foreach ($columnas as $posicion => $columna) {
                            CommaSeparatedTableSearch::searchTerm(
                                $query,
                                $columna,
                                $termino,
                                $posicion === 0 ? 'and' : 'or',
                            );
                        }
                    },
                );
            }
        });

        return $query;
    }
}
