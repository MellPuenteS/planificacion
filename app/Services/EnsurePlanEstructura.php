<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use Illuminate\Support\Collection;

class EnsurePlanEstructura
{
    /**
     * Crea en el plan las filas contenedoras (capítulos, grupos y subgrupos)
     * que falten, para que la estructura fija se vea incluso cuando el plan
     * todavía no tiene actividades.
     *
     * Si el plan ya trae un capítulo o grupo con el mismo nombre (por ejemplo
     * porque se generó desde un documento), se reutiliza esa fila en lugar de
     * duplicarla y se marca como contenedor de solo lectura.
     */
    public function ensure(PlanTrabajo $plan): int
    {
        if ($plan->tipo !== PlanTrabajo::TIPO_GENERAL) {
            return 0;
        }

        $nodos = EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        if ($nodos->isEmpty()) {
            return 0;
        }

        $porPadre = $nodos->groupBy(
            fn (EstructuraPlanAnualNodo $nodo): string => (string) ($nodo->parent_id ?? ''),
        );

        $existentes = Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->get()
            ->groupBy(fn (Actividad $actividad): string => (string) ($actividad->parent_id ?? ''));

        $creados = 0;

        foreach ($porPadre->get('', collect()) as $raiz) {
            $this->crearNodo($plan, $raiz, null, null, null, $porPadre, $existentes, $creados);
        }

        return $creados;
    }

    /**
     * @param  Collection<string, Collection<int, EstructuraPlanAnualNodo>>  $porPadre
     * @param  Collection<string, Collection<int, Actividad>>  $existentes
     */
    private function crearNodo(
        PlanTrabajo $plan,
        EstructuraPlanAnualNodo $nodo,
        ?Actividad $padre,
        ?string $capituloPadre,
        ?string $grupoPadre,
        Collection $porPadre,
        Collection $existentes,
        int &$creados,
    ): void {
        $capitulo = $nodo->nivel === EstructuraPlanAnualNodo::NIVEL_CAPITULO
            ? $nodo->nombre
            : $capituloPadre;

        $grupo = match ($nodo->nivel) {
            EstructuraPlanAnualNodo::NIVEL_CAPITULO => null,
            EstructuraPlanAnualNodo::NIVEL_GRUPO => $nodo->nombre,
            default => $grupoPadre,
        };

        $subgrupo = $nodo->nivel === EstructuraPlanAnualNodo::NIVEL_SUBGRUPO
            ? $nodo->nombre
            : null;

        $hermanos = $existentes->get((string) ($padre?->id ?? ''), collect());
        $actividad = $this->buscarExistente($hermanos, $nodo);

        if ($actividad === null) {
            $actividad = Actividad::query()->create([
                'plan_trabajo_id' => $plan->id,
                'estructura_nodo_id' => $nodo->id,
                'descripcion' => $nodo->nombre,
                'capitulo' => $capitulo,
                'grupo' => $grupo,
                'subgrupo' => $subgrupo,
                'nivel' => $nodo->nivel,
                'ruta' => $nodo->ruta,
                'orden' => $nodo->orden,
                'parent_id' => $padre?->id,
                'solo_lectura' => true,
                'estado' => 'pendiente',
            ]);

            $existentes->put(
                (string) ($padre?->id ?? ''),
                $hermanos->push($actividad),
            );

            $creados++;
        } else {
            $cambios = [
                'estructura_nodo_id' => $nodo->id,
                'capitulo' => $capitulo,
                'grupo' => $grupo,
                'subgrupo' => $subgrupo,
                'nivel' => $nodo->nivel,
                'solo_lectura' => true,
            ];

            if ($actividad->ruta !== $nodo->ruta) {
                $cambios['ruta'] = $nodo->ruta;
            }

            $actividad->update($cambios);
        }

        foreach ($porPadre->get((string) $nodo->id, collect()) as $hijo) {
            $this->crearNodo(
                $plan,
                $hijo,
                $actividad,
                $capitulo,
                $grupo ?? $grupoPadre,
                $porPadre,
                $existentes,
                $creados,
            );
        }
    }

    /**
     * @param  Collection<int, Actividad>  $hermanos
     */
    private function buscarExistente(Collection $hermanos, EstructuraPlanAnualNodo $nodo): ?Actividad
    {
        $clave = $this->clave($nodo->nombre);

        return $hermanos->first(
            fn (Actividad $actividad): bool => $actividad->estructura_nodo_id === $nodo->id,
        ) ?? $hermanos->first(
            fn (Actividad $actividad): bool => $actividad->estructura_nodo_id === null
                && $actividad->nivel === $nodo->nivel
                && $this->clave($actividad->descripcion) === $clave,
        );
    }

    private function clave(?string $nombre): string
    {
        $normalizado = (string) preg_replace(
            '/\s+/u',
            ' ',
            strtolower(trim((string) $nombre)),
        );

        return strtr($normalizado, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
    }
}
