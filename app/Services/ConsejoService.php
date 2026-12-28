<?php

namespace App\Services;

use App\Models\User;
use App\Models\PlanTrabajo;
use App\Models\PlanMes;
use App\Models\PlanItem;
use App\Models\ConsejoDireccion;
use App\Models\ConsejoSesion;
use App\Services\Hierarchy\HierarchyService;
use App\Services\Hierarchy\NivelJerarquico;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ConsejoService
{
    public function __construct(
        protected HierarchyService $hierarchy
    ) {}

    /**
     * Crea un Consejo de Entidad (Ordinario) y sus sesiones.
     */
    public function crearConsejoEntidad(Carbon $fechaInicio, string $lugar, string $periodicidad, ?int $frecuenciaMeses, array $areasInvolucradas)
    {
        $consejo = ConsejoDireccion::create([
            'fecha_hora' => $fechaInicio,
            'lugar' => $lugar,
            'tipo' => 'ordinario',
            'periodicidad' => $periodicidad,
            'frecuencia_personalizada' => $frecuenciaMeses,
            'involucrados' => $areasInvolucradas,
            'estado' => 'programado',
        ]);

        // Crear las sesiones (una por cada fecha calculada)
        $fechas = $this->calcularFechas($fechaInicio, $periodicidad, $frecuenciaMeses);
        $sesiones = [];
        foreach ($fechas as $fecha) {
            $sesiones[] = $consejo->sesiones()->create([
                'fecha_hora' => $fecha,
                'lugar' => $lugar,
                'estado' => 'programada',
            ]);
        }

        // Obtener los Directores de las áreas seleccionadas
        $directores = $this->obtenerDirectoresPorAreas($areasInvolucradas);

        if ($directores->isEmpty()) {
            Log::warning("No se encontraron Directores para el Consejo ID: {$consejo->id}");
            return $consejo;
        }

        // Inyectar en los planes de los Directores
        DB::transaction(function () use ($directores, $sesiones, $consejo) {
            foreach ($sesiones as $sesion) {
                foreach ($directores as $user) {
                    $this->inyectarEnPlan(
                        $user, 
                        $sesion->fecha_hora, 
                        $consejo, 
                        $sesion->id, 
                        'Consejo de Dirección de la Entidad'
                    );
                    $user->notify(new \App\Notifications\ConsejoEntidadCreado($consejo));
                }
            }
        });

        return $consejo;
    }

    /**
     * Crea un Consejo Extraordinario y su única sesión.
     */
    public function crearConsejoExtraordinario(Carbon $fechaHora, string $lugar, array $areasInvolucradas)
    {
        $consejo = ConsejoDireccion::create([
            'fecha_hora' => $fechaHora,
            'lugar' => $lugar,
            'tipo' => 'extraordinario',
            'involucrados' => $areasInvolucradas,
            'estado' => 'programado',
        ]);

        // Crear la única sesión
        $sesion = $consejo->sesiones()->create([
            'fecha_hora' => $fechaHora,
            'lugar' => $lugar,
            'estado' => 'programada',
        ]);

        $directores = $this->obtenerDirectoresPorAreas($areasInvolucradas);

        DB::transaction(function () use ($directores, $sesion, $consejo) {
            foreach ($directores as $user) {
                $this->inyectarEnPlan(
                    $user, 
                    $sesion->fecha_hora, 
                    $consejo, 
                    $sesion->id, 
                    'Consejo de Dirección Extraordinario'
                );
                $user->notify(new \App\Notifications\ConsejoExtraordinarioCreado($consejo));
            }
        });

        return $consejo;
    }

    /**
     * Obtiene los Directores de las áreas seleccionadas.
     */
    private function obtenerDirectoresPorAreas(array $areasIds)
    {
        if (empty($areasIds)) {
            return collect();
        }

        return User::with('cargo')
            ->whereIn('area_id', $areasIds)
            ->get()
            ->filter(function ($user) {
                $nivel = $this->hierarchy->getNivel($user);
                return $nivel === NivelJerarquico::DIRECTIVO_AREA 
                    || $nivel === NivelJerarquico::DIRECTOR_GENERAL;
            });
    }

    /**
     * Inyecta el PlanItem en el plan del usuario.
     */
    public function inyectarEnPlan(User $user, Carbon $fecha, ConsejoDireccion $consejo, ?int $sesionId, string $descripcion)
    {
        $planTrabajo = PlanTrabajo::firstOrCreate(
            [
                'usuario_id' => $user->id,
                'tipo'       => PlanTrabajo::TIPO_INDIVIDUAL,
                'anio'       => $fecha->year,
            ],
            [
                'estado'  => 'borrador',
                'area_id' => $user->area_id,
                'ambito'  => PlanTrabajo::AMBITO_INDIVIDUAL,
                'mes'     => null,
            ]
        );

        $planMes = PlanMes::firstOrCreate(
            [
                'plan_trabajo_id' => $planTrabajo->id,
                'mes'             => $fecha->month,
            ],
            [
                'tipo'   => PlanMes::TIPO_INDIVIDUAL,
                'estado' => PlanMes::ESTADO_BORRADOR,
            ]
        );

        PlanItem::create([
            'plan_mes_id'             => $planMes->id,
            'consejo_sesion_id'       => $sesionId,
            'fecha'                   => $fecha,
            'hora_inicio'             => $fecha->format('H:i:s'),
            'hora_fin'                => $fecha->copy()->addHour()->format('H:i:s'),
            'descripcion'             => $descripcion,
            'lugar'                   => $consejo->lugar,
            'dirige'                  => 'Dirección General',
            'es_titular'              => true,
            'es_nueva'                => false,
            'estado'                  => PlanItem::ESTADO_PENDIENTE,
        ]);
    }

    /**
     * Agrega invitados a una sesión específica.
     */
    public function agregarInvitados(ConsejoSesion $sesion, array $userIds)
    {
        DB::transaction(function () use ($sesion, $userIds) {
            // Sincronizar sin duplicar
            $sesion->invitados()->syncWithoutDetaching($userIds);

            // Inyectar en los planes de los invitados
            foreach ($userIds as $userId) {
                $user = User::find($userId);
                if ($user) {
                    $this->inyectarEnPlan(
                        $user,
                        $sesion->fecha_hora,
                        $sesion->consejoDireccion,
                        $sesion->id,
                        'Consejo de Dirección (Invitado)'
                    );
                    $user->notify(new \App\Notifications\ConsejoEntidadCreado($sesion->consejoDireccion));
                }
            }
        });
    }

    /**
     * Calcula las fechas según la periodicidad seleccionada.
     */
    private function calcularFechas(Carbon $inicio, string $periodicidad, ?int $frecuenciaMeses): array
    {
        $fechas = [];
        $fecha = $inicio->copy();

        if ($periodicidad === 'cada_x_meses' && $frecuenciaMeses > 0) {
            for ($i = 0; $i < 12; $i += $frecuenciaMeses) {
                $fechas[] = $fecha->copy()->addMonths($i);
            }
        } elseif ($periodicidad === 'mensual') {
            for ($i = 0; $i < 12; $i++) {
                $fechas[] = $fecha->copy()->addMonths($i);
            }
        } elseif ($periodicidad === 'quincenal') {
            for ($i = 0; $i < 24; $i++) {
                $fechas[] = $fecha->copy()->addDays($i * 15);
            }
        } elseif ($periodicidad === 'semanal') {
            for ($i = 0; $i < 52; $i++) {
                $fechas[] = $fecha->copy()->addWeeks($i);
            }
        } else {
            $fechas[] = $fecha;
        }

        return $fechas;
    }
}