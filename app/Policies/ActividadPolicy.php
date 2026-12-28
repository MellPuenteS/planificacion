<?php

namespace App\Policies;

use App\Models\Actividad;
use App\Models\User;
use App\Services\UserHierarchyService;

class ActividadPolicy
{
    public function __construct(private UserHierarchyService $hierarchy) {}

    /**
     * ¿Puede el usuario ver la actividad?
     */
    public function view(User $user, Actividad $actividad): bool
    {
        return $user->hasAnyRole(['administrador', 'director', 'especialista'])
            || (int) $actividad->responsable_id === (int) $user->id;
    }

    /**
     * ¿Puede el usuario actualizar o gestionar la actividad?
     */
    public function update(User $user, Actividad $actividad): bool
    {
        return $user->hasAnyRole(['administrador', 'director', 'especialista'])
            || (int) $actividad->responsable_id === (int) $user->id;
    }

    /**
     * ¿Puede el usuario asignar esta actividad a un nuevo responsable?
     * El $nuevoResponsable es opcional para cuando solo se verifica el acceso base.
     */
    public function asignar(User $user, Actividad $actividad, ?User $nuevoResponsable = null): bool
    {
        if (! $this->update($user, $actividad)) {
            return false;
        }

        if ($nuevoResponsable === null) {
            return true;
        }

        return $this->hierarchy->puedeAsignarA($user, $nuevoResponsable);
    }
}