<?php

namespace App\Services;

use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\EstructuraPlanAnualNodo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BuildEstructuraPlanAnual
{
    /**
     * Construye la estructura canónica de capítulos, grupos y subgrupos a
     * partir de los nodos contenedores de un documento ya analizado.
     *
     * El documento de CUPET trae los capítulos como filas "chapter" y los
     * grupos como filas "group". Las filas de continuación (texto que quedó
     * partido en varias celdas) se descartan porque empiezan en minúscula.
     */
    public function build(DocumentoPlanificacion $document): int
    {
        $candidates = ActividadCandidata::query()
            ->where('documento_planificacion_id', $document->id)
            ->whereIn('categoria', ['chapter', 'group'])
            ->orderBy('orden')
            ->orderBy('fila_fuente')
            ->orderBy('id')
            ->get();

        if ($candidates->isEmpty()) {
            return 0;
        }

        $byId = $candidates->keyBy('id');
        $nodesByCandidate = [];
        $ocurrencias = [];
        $creados = 0;

        foreach ($candidates as $candidate) {
            $nombre = $this->limpiarNombre($candidate->actividad ?: $candidate->subgrupo ?: '');

            if (! $this->esNombreValido($nombre)) {
                continue;
            }

            $parentCandidate = $candidate->parent_id !== null
                ? $byId->get($candidate->parent_id)
                : null;

            // Si el padre no vino en el mismo lote, se busca el capítulo por
            // la columna "grupo", que el parser llena con el capítulo.
            if ($parentCandidate === null && $candidate->categoria === 'group' && filled($candidate->grupo)) {
                $parentCandidate = $candidates->first(
                    fn (ActividadCandidata $item): bool => $item->categoria === 'chapter'
                        && $this->clave($item->actividad) === $this->clave($candidate->grupo),
                );
            }

            $parentNode = $parentCandidate !== null
                ? ($nodesByCandidate[$parentCandidate->id] ?? null)
                : null;

            $nivel = match (true) {
                $candidate->categoria === 'chapter' => EstructuraPlanAnualNodo::NIVEL_CAPITULO,
                $parentNode?->nivel === EstructuraPlanAnualNodo::NIVEL_CAPITULO => EstructuraPlanAnualNodo::NIVEL_GRUPO,
                default => EstructuraPlanAnualNodo::NIVEL_SUBGRUPO,
            };

            $clave = $this->clave($nombre);

            if ($clave === '') {
                continue;
            }

            $claveOcurrencia = ($parentNode?->id ?? 'raiz').'|'.$clave;
            $ocurrencia = ($ocurrencias[$claveOcurrencia] ?? 0) + 1;
            $ocurrencias[$claveOcurrencia] = $ocurrencia;

            $node = EstructuraPlanAnualNodo::query()->updateOrCreate(
                [
                    'parent_id' => $parentNode?->id,
                    'plan_trabajo_id' => null,
                    'clave' => $clave,
                    'ocurrencia' => $ocurrencia,
                ],
                [
                    'nivel' => $nivel,
                    'nombre' => $nombre,
                    'orden' => (int) ($candidate->orden ?? $candidate->fila_fuente ?? 0),
                    'ruta' => $this->ruta($parentNode, $nombre, $ocurrencia),
                    'activo' => true,
                ],
            );

            $nodesByCandidate[$candidate->id] = $node;
            $creados++;
        }

        return $creados;
    }

    /**
     * Devuelve la estructura como árbol para la vista del plan.
     *
     * @return Collection<int, EstructuraPlanAnualNodo>
     */
    public function tree(): Collection
    {
        return EstructuraPlanAnualNodo::query()
            ->activos()
            ->whereNull('plan_trabajo_id')
            ->whereNull('parent_id')
            ->with('children.children')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();
    }

    /**
     * Clave estable y compacta para reconocer el mismo nodo aunque cambien
     * mayúsculas, acentos o puntuación. Se guarda como hash porque los
     * nombres del documento pueden superar el límite de un índice.
     */
    public function clave(?string $nombre): string
    {
        $normalizado = Str::of((string) $nombre)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->squish()
            ->toString();

        return sha1($normalizado);
    }

    private function limpiarNombre(?string $nombre): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $nombre));
    }

    private function esNombreValido(string $nombre): bool
    {
        if (mb_strlen($nombre) < 2) {
            return false;
        }

        // Las continuaciones del documento suelen empezar en minúscula.
        $primera = mb_substr($nombre, 0, 1);

        return ! preg_match('/^\p{Ll}/u', $primera);
    }

    private function ruta(?EstructuraPlanAnualNodo $parent, string $nombre, int $ocurrencia): string
    {
        // El segmento se recorta para que la ruta completa siga cabiendo en
        // la columna de las actividades (512 caracteres) incluso con tres
        // niveles de profundidad.
        $segmento = mb_substr(Str::slug($nombre), 0, 60) ?: 'nodo';

        if ($ocurrencia > 1) {
            $segmento .= '-'.$ocurrencia;
        }

        return $parent?->ruta
            ? $parent->ruta.'/'.$segmento
            : $segmento;
    }
}
