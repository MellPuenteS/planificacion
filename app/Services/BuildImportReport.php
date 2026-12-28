<?php

namespace App\Services;

use App\Models\ActividadCandidata;
use App\Models\CandidataOcurrencia;
use App\Models\DocumentoPlanificacion;
use Illuminate\Support\Collection;

class BuildImportReport
{
    /**
     * @return array{
     *     counts: array{
     *         total: int,
     *         chapters: int,
     *         groups: int,
     *         activities: int,
     *         numbered_activities: int,
     *         unnumbered_activities: int,
     *         occurrences: int,
     *         rows_with_warnings: int,
     *         ambiguous_levels: int
     *     },
     *     warnings: list<array{fila: int|null, numero: string|null, actividad: string, alertas: list<string>}>,
     *     ambiguous: list<array{fila: int|null, numero: string|null, actividad: string}>
     * }
     */
    public function build(DocumentoPlanificacion $document): array
    {
        $candidates = ActividadCandidata::query()
            ->where('documento_planificacion_id', $document->id)
            ->orderBy('orden')
            ->orderBy('fila_fuente')
            ->orderBy('id')
            ->get();

        $activities = $candidates->filter(
            static fn (ActividadCandidata $candidate): bool => in_array($candidate->categoria, ['activity', 'task'], true),
        );
        $warnings = $candidates
            ->filter(fn (ActividadCandidata $candidate): bool => $this->warningsFor($candidate) !== [])
            ->map(fn (ActividadCandidata $candidate): array => [
                'fila' => $candidate->fila_fuente,
                'numero' => $candidate->numero_fuente,
                'actividad' => $candidate->actividad,
                'alertas' => $this->warningsFor($candidate),
            ])
            ->values()
            ->all();
        $ambiguous = $candidates
            ->filter(fn (ActividadCandidata $candidate): bool => $this->isAmbiguousLevel($candidate))
            ->map(fn (ActividadCandidata $candidate): array => [
                'fila' => $candidate->fila_fuente,
                'numero' => $candidate->numero_fuente,
                'actividad' => $candidate->actividad,
            ])
            ->values()
            ->all();

        return [
            'counts' => [
                'total' => $candidates->count(),
                'chapters' => $candidates->where('categoria', 'chapter')->count(),
                'groups' => $candidates->where('categoria', 'group')->count(),
                'activities' => $activities->count(),
                'numbered_activities' => $activities->filter(
                    fn (ActividadCandidata $candidate): bool => ! $this->isUnnumbered($candidate),
                )->count(),
                'unnumbered_activities' => $activities->filter(
                    fn (ActividadCandidata $candidate): bool => $this->isUnnumbered($candidate),
                )->count(),
                'occurrences' => $this->occurrenceCount($candidates),
                'rows_with_warnings' => count($warnings),
                'ambiguous_levels' => count($ambiguous),
            ],
            'warnings' => $warnings,
            'ambiguous' => $ambiguous,
        ];
    }

    /**
     * @param  Collection<int, ActividadCandidata>  $candidates
     */
    private function occurrenceCount(Collection $candidates): int
    {
        $ids = $candidates->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return CandidataOcurrencia::query()
            ->whereIn('actividad_candidata_id', $ids)
            ->count();
    }

    private function isUnnumbered(ActividadCandidata $candidate): bool
    {
        return is_string($candidate->numero_fuente)
            && str_starts_with($candidate->numero_fuente, 'S/N-');
    }

    /**
     * @return list<string>
     */
    private function warningsFor(ActividadCandidata $candidate): array
    {
        $warnings = $candidate->alertas_importacion ?? [];

        return array_values(array_filter(
            is_array($warnings) ? $warnings : [],
            static fn (mixed $warning): bool => is_string($warning) && trim($warning) !== '',
        ));
    }

    private function isAmbiguousLevel(ActividadCandidata $candidate): bool
    {
        if ($candidate->nivel === 'a_confirmar') {
            return true;
        }

        foreach ($this->warningsFor($candidate) as $warning) {
            if (str_contains(mb_strtolower($warning), 'nivel')
                || str_contains(mb_strtolower($warning), 'capítulo o un grupo')) {
                return true;
            }
        }

        return false;
    }
}
