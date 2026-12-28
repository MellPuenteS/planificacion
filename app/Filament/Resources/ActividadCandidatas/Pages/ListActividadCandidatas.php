<?php

namespace App\Filament\Resources\ActividadCandidatas\Pages;

use App\Filament\Resources\ActividadCandidatas\ActividadCandidataResource;
use App\Models\ActividadCandidata;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\GenerateAnnualGeneralPlan;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListActividadCandidatas extends ListRecords
{
    protected static string $resource = ActividadCandidataResource::class;

    /**
     * Categorías que se pueden marcar para incluir en el plan. Las notas del
     * documento no se planifican.
     */
    private const CATEGORIAS_SELECCIONABLES = ['chapter', 'group', 'activity', 'task'];

    public function getSubheading(): ?string
    {
        return 'Filtra por documento o busca términos y usa «Marcar coincidencias» para marcar todos los resultados de una vez, en todas las páginas. Después usa «Aprobar incluidas» y guarda el Plan Anual RHD.';
    }

    /**
     * Marca o desmarca de una sola vez todos los resultados que coinciden con
     * los filtros y la búsqueda actuales, sin importar la paginación.
     */
    public function marcarCoincidencias(bool $marcar = true): void
    {
        $this->autorizarRevision();

        $query = $this->consultaCoincidencias();

        if ($query === null) {
            return;
        }

        $total = (clone $query)->count();

        if ($total === 0) {
            Notification::make()
                ->title('No hay actividades que coincidan con los filtros actuales')
                ->warning()
                ->send();

            return;
        }

        $query->update([
            'seleccionada' => $marcar,
            'seleccion' => $marcar ? 'auto' : 'no',
        ]);

        $this->flushCachedTableRecords();

        Notification::make()
            ->title($marcar
                ? "Se marcaron {$total} actividades"
                : "Se desmarcaron {$total} actividades")
            ->body('Se aplicó a todos los resultados de los filtros, incluidas las demás páginas.')
            ->success()
            ->send();
    }

    /**
     * Aprueba de una sola vez todas las actividades marcadas para incluir que
     * coinciden con los filtros actuales, sin importar la paginación.
     */
    public function aprobarIncluidas(): void
    {
        $user = $this->autorizarRevision();

        $query = $this->consultaAprobables();

        if ($query === null) {
            return;
        }

        $total = (clone $query)->count();

        if ($total === 0) {
            Notification::make()
                ->title('No hay actividades marcadas pendientes de aprobar')
                ->body('Marca las actividades que quieres incluir o ajusta los filtros.')
                ->warning()
                ->send();

            return;
        }

        $query->update([
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'revisado_por' => $user->id,
            'revisado_en' => now(),
            'revision_nota' => null,
        ]);

        $this->flushCachedTableRecords();

        Notification::make()
            ->title("Se aprobaron {$total} actividades")
            ->body('Quedaron listas para incorporarse al Plan Anual RHD.')
            ->success()
            ->send();
    }

    /**
     * Agrega al plan elegido todas las actividades seleccionadas que coinciden
     * con los filtros actuales, aunque no estén aprobadas. Las repetidas en el
     * mismo grupo o subgrupo quedan en estado «revisión».
     */
    public function agregarSeleccionadasAlPlan(?int $planId): void
    {
        $user = $this->autorizarRevision();

        $plan = $planId !== null
            ? PlanTrabajo::query()->where('tipo', PlanTrabajo::TIPO_GENERAL)->find($planId)
            : null;

        if (! $plan instanceof PlanTrabajo) {
            Notification::make()
                ->title('Elige un Plan Anual RHD de destino')
                ->warning()
                ->send();

            return;
        }

        $query = $this->consultaCoincidencias();

        if ($query === null) {
            return;
        }

        $candidates = $query->where('seleccionada', true)->get();

        if ($candidates->isEmpty()) {
            Notification::make()
                ->title('No hay actividades seleccionadas con los filtros actuales')
                ->body('Marca las actividades que quieres agregar o ajusta los filtros.')
                ->warning()
                ->send();

            return;
        }

        $service = app(GenerateAnnualGeneralPlan::class);
        $copiadas = 0;
        $revisadas = 0;

        foreach ($candidates as $candidate) {
            if ($candidate->estado !== ActividadCandidata::ESTADO_APROBADA) {
                $candidate->update([
                    'estado' => ActividadCandidata::ESTADO_APROBADA,
                    'revisado_por' => $user->id,
                    'revisado_en' => now(),
                ]);
            }

            $resultado = $service->agregarManual($candidate, $plan, $user);

            if ($resultado['copiada']) {
                $copiadas++;
            } elseif ($resultado['revisada']) {
                $revisadas++;
            }
        }

        $this->flushCachedTableRecords();

        Notification::make()
            ->title("Actividades agregadas al Plan Anual RHD {$plan->anio}")
            ->body(sprintf(
                '%d incorporadas, %d en revisión por estar repetidas en el mismo grupo o subgrupo.',
                $copiadas,
                $revisadas,
            ))
            ->status($revisadas > 0 ? 'warning' : 'success')
            ->send();
    }

    public function descripcionMarcarCoincidencias(): string
    {
        $total = $this->consultaCoincidencias()?->count() ?? 0;

        return $total === 0
            ? 'No hay actividades que coincidan con los filtros y la búsqueda actuales.'
            : "Se marcarán {$total} actividades que coinciden con los filtros y la búsqueda actuales, en todas las páginas.";
    }

    public function descripcionDesmarcarCoincidencias(): string
    {
        $total = $this->consultaCoincidencias()?->count() ?? 0;

        return $total === 0
            ? 'No hay actividades que coincidan con los filtros y la búsqueda actuales.'
            : "Se desmarcarán {$total} actividades que coinciden con los filtros y la búsqueda actuales, en todas las páginas.";
    }

    public function descripcionAprobarIncluidas(): string
    {
        $total = $this->consultaAprobables()?->count() ?? 0;

        return $total === 0
            ? 'No hay actividades marcadas pendientes de aprobar con los filtros actuales.'
            : "Se aprobarán {$total} actividades marcadas para incluir que coinciden con los filtros actuales, en todas las páginas.";
    }

    /**
     * Resultados marcables de la consulta filtrada actual.
     */
    private function consultaCoincidencias(): ?Builder
    {
        $query = $this->getFilteredTableQuery();

        if ($query === null) {
            return null;
        }

        return $query
            ->reorder()
            ->where('estado', '!=', ActividadCandidata::ESTADO_GENERADA)
            ->whereIn('categoria', self::CATEGORIAS_SELECCIONABLES);
    }

    /**
     * Resultados aprobables de la consulta filtrada actual.
     */
    private function consultaAprobables(): ?Builder
    {
        $query = $this->getFilteredTableQuery();

        if ($query === null) {
            return null;
        }

        return $query
            ->reorder()
            ->where('estado', ActividadCandidata::ESTADO_PENDIENTE)
            ->where('seleccionada', true)
            ->whereIn('categoria', ['activity', 'task']);
    }

    private function autorizarRevision(): User
    {
        $user = auth()->user();

        abort_unless(
            $user instanceof User
                && $user->hasRole('administrador')
                && $user->can('update_actividad_candidata'),
            403,
        );

        return $user;
    }

    /**
     * Marca o desmarca una actividad y toda su rama (regla 3.2). Las
     * candidatas ya generadas no se tocan porque ya forman parte de un plan.
     */
    public function toggleSeleccion(int $recordId, bool $state): void
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $user->can('update_actividad_candidata')) {
            abort(403);
        }

        $record = ActividadCandidata::find($recordId);
        if (! $record || $record->estado === ActividadCandidata::ESTADO_GENERADA) {
            return;
        }

        $record->update([
            'seleccion' => $state ? 'manual' : 'no',
            'seleccionada' => $state,
        ]);

        $ruta = $record->ruta;

        if (is_string($ruta) && $ruta !== '') {
            ActividadCandidata::query()
                ->where('documento_planificacion_id', $record->documento_planificacion_id)
                ->where('ruta', 'like', $ruta.'/%')
                ->where('estado', '!=', ActividadCandidata::ESTADO_GENERADA)
                ->update([
                    'seleccionada' => $state,
                    'seleccion' => $state ? 'por_padre' : 'no',
                ]);
        }

        // No reseteamos la tabla: así se conservan el filtro por documento y la
        // página actual. Livewire vuelve a renderizar las filas con el estado
        // de selección actualizado.
    }
}
