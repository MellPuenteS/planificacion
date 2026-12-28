<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\ActividadOcurrencia;
use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Consultas agregadas del escritorio. Todas respetan la visibilidad por rol
 * para que cada usuario vea únicamente la información que le corresponde.
 */
class DashboardMetrics
{
    /**
     * @return array{
     *     planes: int,
     *     actividades: int,
     *     tareas_mes: int,
     *     cumplidas: int,
     *     planificadas: int,
     *     pendientes: int,
     *     nuevas: int,
     *     porcentaje: float
     * }
     */
    public function resumen(User $user): array
    {
        $planIds = $this->planesVisibles($user)->pluck('id');
        $items = $this->itemsDelMes($user);

        $planificadas = $items->where('es_nueva', false);
        $cumplidas = $planificadas->where('estado', PlanItem::ESTADO_CUMPLIDA)->count();
        $pendientes = $planificadas->where('estado', PlanItem::ESTADO_PENDIENTE)->count();

        return [
            'planes' => $planIds->count(),
            'actividades' => $planIds->isEmpty()
                ? 0
                : Actividad::query()->whereIn('plan_trabajo_id', $planIds)->count(),
            'tareas_mes' => $items->count(),
            'cumplidas' => $cumplidas,
            'planificadas' => $planificadas->count(),
            'pendientes' => $pendientes,
            'nuevas' => $items->where('es_nueva', true)->count(),
            'porcentaje' => $planificadas->count() > 0
                ? round(($cumplidas / $planificadas->count()) * 100, 1)
                : 0.0,
        ];
    }

    /**
     * Cantidad de actividades con fecha en cada mes del año indicado. Se usan
     * las ocurrencias y, cuando una actividad no tiene ocurrencias, su fecha
     * de inicio.
     *
     * @return array<int, int> Doce posiciones, de enero a diciembre.
     */
    public function actividadesPorMes(User $user, int $anio): array
    {
        $conteo = array_fill(1, 12, 0);
        $planIds = $this->planesVisibles($user)->pluck('id');

        if ($planIds->isEmpty()) {
            return $conteo;
        }

        $fechas = ActividadOcurrencia::query()
            ->whereHas('actividad', fn ($query) => $query->whereIn('plan_trabajo_id', $planIds))
            ->whereYear('fecha_inicio', $anio)
            ->pluck('fecha_inicio')
            ->merge(
                Actividad::query()
                    ->whereIn('plan_trabajo_id', $planIds)
                    ->whereYear('fecha_inicio', $anio)
                    ->whereDoesntHave('ocurrencias')
                    ->pluck('fecha_inicio'),
            );

        foreach ($fechas as $fecha) {
            if ($fecha !== null) {
                $conteo[$fecha->month]++;
            }
        }

        return $conteo;
    }

    /**
     * @return array<string, int>
     */
    public function planesPorTipo(User $user): array
    {
        $conteo = $this->planesVisibles($user)
            ->select('tipo')
            ->get()
            ->countBy('tipo');

        $tipos = [
            PlanTrabajo::TIPO_GENERAL => 'Plan Anual RHD',
            PlanTrabajo::TIPO_AREA => 'De área',
            PlanTrabajo::TIPO_INDIVIDUAL => 'Individual',
            PlanTrabajo::TIPO_MENSUAL => 'Mensual',
            PlanTrabajo::TIPO_ANUAL => 'Anual',
        ];

        $resultado = [];

        foreach ($tipos as $tipo => $etiqueta) {
            $resultado[$etiqueta] = (int) $conteo->get($tipo, 0);
        }

        return $resultado;
    }

    /**
     * Estados de las tareas del mes en curso.
     *
     * @return array<string, int>
     */
    public function cumplimientoMes(User $user): array
    {
        $items = $this->itemsDelMes($user);

        return [
            PlanItem::ESTADO_PENDIENTE => $items->where('estado', PlanItem::ESTADO_PENDIENTE)->count(),
            PlanItem::ESTADO_CUMPLIDA => $items->where('estado', PlanItem::ESTADO_CUMPLIDA)->count(),
            PlanItem::ESTADO_INCUMPLIDA => $items->where('estado', PlanItem::ESTADO_INCUMPLIDA)->count(),
            PlanItem::ESTADO_SUSPENDIDA => $items->where('estado', PlanItem::ESTADO_SUSPENDIDA)->count(),
            PlanItem::ESTADO_POSPUESTA => $items->where('estado', PlanItem::ESTADO_POSPUESTA)->count(),
            PlanItem::ESTADO_CANCELADA => $items->where('estado', PlanItem::ESTADO_CANCELADA)->count(),
        ];
    }

    /**
     * @return Builder<PlanTrabajo>
     */
    private function planesVisibles(User $user)
    {
        return PlanTrabajo::query()->visibleTo($user);
    }

    /**
     * @return Collection<int, PlanItem>
     */
    private function itemsDelMes(User $user): Collection
    {
        $ahora = now();

        $planMesIds = PlanMes::query()
            ->where('mes', $ahora->month)
            ->whereHas(
                'planTrabajo',
                fn ($query) => $query
                    ->visibleTo($user)
                    ->where('anio', $ahora->year),
            )
            ->pluck('id');

        if ($planMesIds->isEmpty()) {
            return collect();
        }

        return PlanItem::query()
            ->whereIn('plan_mes_id', $planMesIds)
            ->get(['id', 'plan_mes_id', 'estado', 'es_nueva', 'fecha']);
    }
}
