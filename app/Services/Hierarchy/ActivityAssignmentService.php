<?php

namespace App\Services\Hierarchy;

use App\Models\Actividad;
use App\Models\PlanTrabajo;
use App\Models\SolicitudAsignacion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Chumano\Area;

class ActivityAssignmentService
{
    public function __construct(
        protected HierarchyService $hierarchy
    ) {}

    /**
     * Intenta asignar una actividad. Si es de otra área, crea una solicitud.
     * 
     * @return array{status: string, mensaje: string, actividad?: Actividad}
     */
        public function asignar(User $asignador, Actividad $actividadOriginal, User $destinatario, bool $forzarDuplicado = false): array
    {
        // 1. Validaciones de Jerarquía y Área
        if (!$asignador->hasRole('administrador')) {
            
            if ($asignador->area_id === $destinatario->area_id) {
                // MISMA ÁREA: Exigir jerarquía estricta (Jefe manda a subordinado)
                if (!$this->hierarchy->esSuperior($asignador, $destinatario)) {
                    throw ValidationException::withMessages([
                        'destinatario' => 'En tu misma área, solo puedes asignar tareas a personas de menor rango jerárquico.'
                    ]);
                }
                        } else {
                // DIFERENTE ÁREA: Se envía como solicitud.
                // El permiso 'asignar_actividades_otras_areas' es la ÚNICA regla.
                // Si un admin le dio el permiso, puede. Si se lo quitó, no.
                if (! $asignador->hasPermissionTo('asignar_actividades_otras_areas')) {
                    throw ValidationException::withMessages([
                        'destinatario' => 'No tienes permiso para enviar solicitudes de asignación a otras áreas. Contacta al administrador si necesitas este permiso.'
                    ]);
                }
            }
        }

        // 2. Si es de la misma área (o es admin) -> Asignación directa
        if ($asignador->area_id === $destinatario->area_id || $asignador->hasRole('administrador')) {
            
            if (!$forzarDuplicado) {
                $existe = Actividad::where('responsable_id', $destinatario->id)
                    ->where('origen_actividad_id', $actividadOriginal->id)
                    ->exists();

                if ($existe) {
                    throw ValidationException::withMessages([
                        'actividad' => 'Esta actividad ya fue asignada previamente a este trabajador.'
                    ]);
                }
            }

            $nuevaActividad = $this->crearActividadEnPlan($destinatario, $actividadOriginal);

            // Disparar notificación directa
            $destinatario->notify(new \App\Notifications\ActividadAsignada($nuevaActividad, $asignador));

            return [
                'status' => 'asignada_directamente',
                'mensaje' => 'Actividad asignada y añadida al plan del trabajador.',
                'actividad' => $nuevaActividad,
            ];
        }

        // 3. Es de otra área -> Crear Solicitud Pendiente
        $solicitud = SolicitudAsignacion::create([
            'actividad_origen_id' => $actividadOriginal->id,
            'asignador_id'        => $asignador->id,
            'destinatario_id'     => $destinatario->id,
            'estado'              => 'pendiente',
        ]);

        // Disparar notificación de solicitud
        $destinatario->notify(new \App\Notifications\SolicitudAsignacionRecibida($solicitud));

        return [
            'status' => 'solicitud_enviada',
            'mensaje' => 'Solicitud enviada al Directivo del área destino. Debes esperar su aprobación.',
        ];
    }
  public function aceptarSolicitud(SolicitudAsignacion $solicitud): Actividad
{
    if ($solicitud->estado !== 'pendiente') {
        throw ValidationException::withMessages(['solicitud' => 'Esta solicitud ya fue procesada.']);
    }

    return DB::transaction(function () use ($solicitud) {
        $solicitud->update(['estado' => 'aceptada']);

        $actividad = $this->crearActividadEnPlan(
            $solicitud->destinatario, 
            $solicitud->actividadOrigen
        );

        // 🔑 Notificar al asignador original que fue ACEPTADA
        $solicitud->asignador->notify(new \App\Notifications\SolicitudAceptada($solicitud));

        return $actividad;
    });
}

public function rechazarSolicitud(SolicitudAsignacion $solicitud, string $motivo): void
{
    if ($solicitud->estado !== 'pendiente') {
        throw ValidationException::withMessages(['solicitud' => 'Esta solicitud ya fue procesada.']);
    }

    $solicitud->update([
        'estado' => 'rechazada',
        'motivo_rechazo' => $motivo,
    ]);

    // 🔑 Notificar al asignador original que fue RECHAZADA
    $solicitud->asignador->notify(new \App\Notifications\SolicitudRechazada($solicitud));
}
    /**
     * Lógica interna: Busca o crea el plan, y clona la actividad con sus días.
     */
    private function crearActividadEnPlan(User $destinatario, Actividad $original): Actividad
    {
        // 1. Determinar el mes y año de la actividad
        $fecha = $original->fecha_inicio ? Carbon::parse($original->fecha_inicio) : now();
        $mes = $fecha->month;
        $anio = $fecha->year;

        // 2. Buscar o crear el Plan Individual
        $plan = PlanTrabajo::firstOrCreate(
            [
                'usuario_id' => $destinatario->id,
                'tipo'       => 'individual',
                'mes'        => $mes,
                'anio'       => $anio,
            ],
            [
                'estado'  => 'borrador', // Ajusta esto si usas 'nuevo plan'
                'area_id' => $destinatario->area_id,
            ]
        );

        // 3. Clonar la actividad
        $nueva = $original->replicate();
        $nueva->plan_trabajo_id = $plan->id;
        $nueva->responsable_id = $destinatario->id;
        $nueva->origen_actividad_id = $original->id; // Trazabilidad
        $nueva->estado = 'pendiente';
        $nueva->solo_lectura = true; // Opcional: si quieres que el trabajador no la edite
        $nueva->save();

        // 4. Clonar las ocurrencias (los días)
        foreach ($original->ocurrencias as $ocurrencia) {
            $nuevaOcurrencia = $ocurrencia->replicate();
            $nuevaOcurrencia->actividad_id = $nueva->id;
            $nuevaOcurrencia->save();
        }

        return $nueva;
    }
        /**
     * Encuentra al receptor ideal para una solicitud cross-area.
     */
    public function encontrarReceptorIdeal(int $areaId): ?User
    {
        // Orden de prioridad basado en el nombre del cargo
        $cargosPrioridad = [
            'DIRECTIVO',
            'ESPECIALISTA PRINCIPAL',
            'ESPECIALISTA A',
        ];

        foreach ($cargosPrioridad as $cargo) {
            $user = User::where('area_id', $areaId)
                ->whereHas('cargo', fn($q) => $q->where('name', 'like', "%{$cargo}%"))
                ->first();

            if ($user) {
                return $user;
            }
        }

        return null; // El área está totalmente vacía
    }
  
    /**
     * Asigna una actividad a un área específica.
     * Busca al Directivo (o Especialista Principal/A) y le envía la solicitud/actividad.
     */
    public function asignarAArea(User $asignador, Actividad $actividadOriginal, Area $areaDestino): array
    {
        // 1. Encontrar al receptor ideal usando la lógica que ya creaste
        $receptor = $this->encontrarReceptorIdeal($areaDestino->id);

        if (!$receptor) {
            throw ValidationException::withMessages([
                'area_id' => "El área {$areaDestino->name} no tiene ningún directivo ni especialista asignado. Contacta al administrador."
            ]);
        }

        // 2. Delegamos al método asignar() que ya tienes.
        // Él se encargará de ver si es misma área o cross-area, y de crear la solicitud.
        return $this->asignar($asignador, $actividadOriginal, $receptor);
    }
}