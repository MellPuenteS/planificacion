<?php

namespace App\Services;

use App\Models\User;
use App\Models\Chumano\Area;
use App\Models\Chumano\AreaCargo;

class UserHierarchyService
{
    /**
     * Determina si un usuario (actor) puede asignar una actividad a otro (target).
     */
    public function puedeAsignarA(User $actor, User $target): bool
    {
        // 1. Uno siempre puede asignarse a sí mismo
        if ($actor->is($target)) {
            return true;
        }

        // 2. Administrador puede asignar a cualquiera
        if ($actor->hasRole('administrador')) {
            return true;
        }

        // 3. Director y Especialista Admin: validar por área y subáreas
        if ($actor->area_id !== null && $this->tienePoderSobreArea($actor)) {
            $areasPermitidas = Area::idsWithDescendants((string) $actor->area_id);
            return in_array((string) $target->area_id, $areasPermitidas, true);
        }

        // 4. Especialista normal / Trabajador: solo a sí mismo (validado en paso 1)
        return false;
    }

    /**
     * Verifica si el usuario tiene poder de mando sobre su área.
     */
    public function tienePoderSobreArea(User $user): bool
    {
        if ($user->hasRole('director')) {
            return true;
        }

        if ($user->hasRole('especialista') && $user->area_id && $user->cargo_id) {
            return AreaCargo::query()
                ->where('area_id', $user->area_id)
                ->where('cargo_id', $user->cargo_id)
                ->where('admin', true)
                ->exists();
        }

        return false;
    }
}