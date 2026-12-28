<?php

namespace App\Services\Hierarchy;

use App\Models\User;
use Illuminate\Support\Collection;

class HierarchyService
{
    /**
     * Obtiene el nivel jerárquico de un usuario basado en su cargo.
     */
        public function getNivel(User $user): NivelJerarquico
    {
        // Regla de oro: El administrador siempre manda.
        if ($user->hasRole('administrador')) {
            return NivelJerarquico::DIRECTOR_GENERAL; // Le damos nivel 1
        }

        return NivelJerarquico::desdeCargo($user->cargo?->name);
    }

    /**
     * Devuelve true si $jefe es jerárquicamente superior a $empleado.
     *
     * Reglas aplicadas en orden:
     * 1. Si están en la cadena de mando (superior_id), el jefe manda.
     * 2. El Director General manda sobre todos.
     * 3. Si están en la misma área, el nivel menor manda.
     * 4. Si están en áreas distintas, NO manda (salvo Director General).
     */
    public function esSuperior(User $jefe, User $empleado): bool
    {
        if ($jefe->id === $empleado->id) {
            return false;
        }

        // Regla 1: cadena de mando explícita
        if (in_array($empleado->id, $jefe->subordinadoIds(), true)) {
            return true;
        }

        // Regla 2: el Director General manda sobre todos
        if ($this->getNivel($jefe) === NivelJerarquico::DIRECTOR_GENERAL) {
            return true;
        }

        // Regla 3: misma área, comparar niveles
        $restringirPorArea = config('hierarchy.restringir_por_area', true);
        if ($restringirPorArea && $jefe->area_id !== $empleado->area_id) {
            return false;
        }

        return $this->getNivel($jefe)->esMayorQue($this->getNivel($empleado));
    }

    /**
     * Devuelve true si $usuario puede aprobar/validar acciones de $otro.
     * Alias semántico de esSuperior, pero más legible en tu módulo.
     */
    public function puedeAprobarA(User $usuario, User $otro): bool
    {
        return $this->esSuperior($usuario, $otro);
    }

    /**
     * Devuelve los usuarios que están jerárquicamente por encima del usuario.
     * (Para mostrar en un selector de "aprobador").
     *
     * @return Collection<int, User>
     */
    public function superiores(User $user): Collection
    {
        $query = User::query()->where('id', '!=', $user->id);

        $restringirPorArea = config('hierarchy.restringir_por_area', true);
        if ($restringirPorArea && $user->area_id !== null) {
            $query->where(function ($q) use ($user) {
                $q->where('area_id', $user->area_id)
                  ->orWhereHas('cargo', function ($cargoQ) {
                      $cargoQ->whereIn('nombre', ['Director General']);
                  });
            });
        }

        return $query->get()->filter(
            fn (User $candidato) => $this->esSuperior($candidato, $user)
        )->values();
    }

    /**
     * Devuelve los subordinados directos + indirectos del usuario.
     * Reutiliza el método existente del modelo User.
     *
     * @return Collection<int, User>
     */
    public function subordinados(User $user): Collection
    {
        return User::whereIn('id', $user->subordinadoIds())->get();
    }

    /**
     * Devuelve el nivel como entero para ordenar o comparar rápido.
     */
    public function nivelEntero(User $user): int
    {
        return $this->getNivel($user)->value;
    }
}