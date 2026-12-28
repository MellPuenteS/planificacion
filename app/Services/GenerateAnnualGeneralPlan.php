<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class GenerateAnnualGeneralPlan
{
    private const INSERT_CHUNK_SIZE = 500;

    /**
     * Categorías que pueden convertirse en nodos del plan general: hojas
     * (actividades y tareas) y contenedores seleccionados directamente
     * (capítulos y grupos). Las notas nunca entran.
     */
    private const CATEGORIAS_PLANIFICABLES = ['activity', 'task', 'chapter', 'group'];

    /**
     * Resumen de la última operación: cuántas actividades se incorporaron,
     * cuántas quedaron en revisión por estar repetidas y cuántas se
     * omitieron. Lo usan las acciones de Filament para el mensaje final.
     *
     * @var array{copiadas: int, revisadas: int, omitidas: int}
     */
    public array $ultimoResumen = ['copiadas' => 0, 'revisadas' => 0, 'omitidas' => 0];

    /**
     * Paso 5 del flujo (Guardado): en una transacción se crea (o se reutiliza)
     * el plan anual general destino y se copian los nodos seleccionados con sus
     * ancestros y sus ocurrencias.
     *
     * Si la actividad ya existe en el mismo grupo o subgrupo del plan destino
     * no se vuelve a copiar: la candidata queda en estado «revisión» con una
     * nota que explica dónde está el duplicado.
     *
     * Las inserciones se hacen con el constructor de consultas: un
     * firstOrCreate por fila abre un savepoint por nodo y agota la memoria
     * compartida de PostgreSQL cuando el plan trae miles de filas.
     *
     * @param  PlanTrabajo|null  $destination  Plan elegido por el usuario. Si
     *                                         es null se busca (o crea) el del
     *                                         año del documento.
     */
    public function generate(
        DocumentoPlanificacion $document,
        User $actor,
        ?PlanTrabajo $destination = null,
    ): PlanTrabajo {
        if (! $actor->hasRole('administrador')) {
            abort(403);
        }

        if ($destination !== null && $destination->tipo !== PlanTrabajo::TIPO_GENERAL) {
            throw new RuntimeException('El plan elegido no es un Plan Anual RHD.');
        }

        $this->ultimoResumen = ['copiadas' => 0, 'revisadas' => 0, 'omitidas' => 0];

        $lockKey = $destination !== null
            ? "generar-plan-general-{$destination->id}"
            : "generar-plan-general-{$document->anio}";

        return Cache::lock($lockKey, 120)
            ->block(10, fn (): PlanTrabajo => DB::transaction(
                fn (): PlanTrabajo => $this->generar($document, $actor, $destination),
            ));
    }

    private function generar(
        DocumentoPlanificacion $document,
        User $actor,
        ?PlanTrabajo $destination,
    ): PlanTrabajo {
        // La estructura fija se toma del documento que se está guardando. Es
        // idempotente: solo agrega los capítulos, grupos y subgrupos que
        // falten en la estructura canónica.
        app(BuildEstructuraPlanAnual::class)->build($document);

        /** @var Collection<int, ActividadCandidata> $candidates */
        $candidates = ActividadCandidata::query()
            ->where('documento_planificacion_id', $document->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $activityByCandidateId = $candidates
            ->filter(fn (ActividadCandidata $candidate): bool => $candidate->actividad_generada_id !== null)
            ->pluck('actividad_generada_id', 'id')
            ->all();

        $selectedCandidateIds = $candidates
            ->filter(fn (ActividadCandidata $candidate): bool => $candidate->seleccionada
                && $candidate->estado === ActividadCandidata::ESTADO_APROBADA
                && in_array($candidate->categoria, self::CATEGORIAS_PLANIFICABLES, true))
            ->keys()
            ->all();

        $candidateIdsToCopy = array_unique([
            ...$this->ancestorIdsOf($candidates, $selectedCandidateIds),
            ...$selectedCandidateIds,
        ]);

        $plan = $destination ?? PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->where('anio', $document->anio)
            ->lockForUpdate()
            ->first();

        if ($candidateIdsToCopy === [] && $plan !== null) {
            // Aunque no haya nada nuevo que copiar, el plan debe mostrar la
            // estructura fija de capítulos, grupos y subgrupos.
            app(EnsurePlanEstructura::class)->ensure($plan);

            return $plan;
        }

        if ($candidateIdsToCopy === []) {
            throw new RuntimeException("No hay actividades aprobadas para el año {$document->anio}.");
        }

        if ($plan === null) {
            $plan = PlanTrabajo::query()->create([
                'tipo' => PlanTrabajo::TIPO_GENERAL,
                'ambito' => PlanTrabajo::AMBITO_ENTIDAD,
                'anio' => $document->anio,
                'mes' => null,
                'usuario_id' => $actor->id,
                'area_id' => null,
                'estado' => 'borrador',
            ]);
        } elseif ($plan->ambito !== PlanTrabajo::AMBITO_ENTIDAD) {
            $plan->update(['ambito' => PlanTrabajo::AMBITO_ENTIDAD]);
        }

        // La estructura canónica se materializa antes de copiar para que las
        // actividades caigan en el grupo/subgrupo que les corresponde.
        app(EnsurePlanEstructura::class)->ensure($plan);

        $this->copyCandidateTree($document, $plan, $candidates, $candidateIdsToCopy, $activityByCandidateId);

        return $plan->fresh();
    }

    /**
     * Añade una sola candidata al plan elegido, sin depender de filtros ni de
     * aprobaciones previas. Se usa desde la tabla de candidatas cuando el
     * usuario escoge actividades a mano.
     *
     * @return array{copiada: bool, revisada: bool, mensaje: string}
     */
    public function agregarManual(ActividadCandidata $candidate, PlanTrabajo $plan, User $actor): array
    {
        if (! $actor->hasRole('administrador')) {
            abort(403);
        }

        if ($plan->tipo !== PlanTrabajo::TIPO_GENERAL) {
            throw new RuntimeException('El plan elegido no es un Plan Anual RHD.');
        }

        if (! in_array($candidate->categoria, self::CATEGORIAS_PLANIFICABLES, true)) {
            throw new RuntimeException('Las notas del documento no se pueden planificar.');
        }

        return DB::transaction(function () use ($candidate, $plan, $actor): array {
            $plan = PlanTrabajo::query()->lockForUpdate()->findOrFail($plan->id);
            $candidate = ActividadCandidata::query()->lockForUpdate()->findOrFail($candidate->id);

            // Si ya fue incorporada antes (por ejemplo, al guardar el plan
            // completo) no se vuelve a copiar.
            if ($candidate->actividad_generada_id !== null) {
                return [
                    'copiada' => false,
                    'revisada' => false,
                    'mensaje' => 'La actividad ya estaba incorporada al plan.',
                ];
            }

            // Si todavía no hay estructura canónica (por ejemplo, un documento
            // viejo), se construye a partir del documento de la candidata.
            if (! EstructuraPlanAnualNodo::query()->exists()) {
                $documento = $candidate->documentoPlanificacion()->first();

                if ($documento instanceof DocumentoPlanificacion) {
                    app(BuildEstructuraPlanAnual::class)->build($documento);
                }
            }

            app(EnsurePlanEstructura::class)->ensure($plan);

            $mapa = $this->mapaNodosEstructura($plan);

            // Si la candidata es un capítulo o grupo de la estructura fija, se
            // reutiliza el contenedor ya creado en el plan.
            $contenedor = $this->contenedorDeEstructura($plan, $candidate, $mapa);

            if ($contenedor !== null) {
                $candidate->update([
                    'estado' => ActividadCandidata::ESTADO_GENERADA,
                    'actividad_generada_id' => $contenedor->id,
                    'revisado_por' => $actor->id,
                    'revisado_en' => now(),
                ]);

                return [
                    'copiada' => true,
                    'revisada' => false,
                    'mensaje' => 'El capítulo o grupo ya forma parte de la estructura fija del plan.',
                ];
            }

            $vistas = $this->actividadesExistentes($plan);

            $resultado = $this->copiarUna($plan, $candidate, $mapa, $vistas, now());

            if ($resultado['copiada'] && $resultado['actividad_id'] !== null) {
                // La actividad conserva los días que traía el documento.
                $this->copyOccurrences(
                    $candidate->documentoPlanificacion()->firstOrFail(),
                    collect([$candidate->id => $candidate]),
                    [$candidate->id],
                    [$candidate->id => $resultado['actividad_id']],
                );

                $candidate->update([
                    'estado' => ActividadCandidata::ESTADO_GENERADA,
                    'actividad_generada_id' => $resultado['actividad_id'],
                    'revisado_por' => $actor->id,
                    'revisado_en' => now(),
                ]);
            }

            return [
                'copiada' => $resultado['copiada'],
                'revisada' => $resultado['revisada'],
                'mensaje' => $resultado['mensaje'],
            ];
        });
    }

    /**
     * @param  Collection<int, ActividadCandidata>  $candidates
     * @param  list<int>  $selectedCandidateIds
     * @return list<int>
     */
    private function ancestorIdsOf($candidates, array $selectedCandidateIds): array
    {
        $ancestorIds = [];

        foreach ($selectedCandidateIds as $candidateId) {
            $parentId = $candidates[$candidateId]?->parent_id;

            while ($parentId !== null && isset($candidates[$parentId]) && ! isset($ancestorIds[$parentId])) {
                $ancestorIds[$parentId] = true;
                $parentId = $candidates[$parentId]->parent_id;
            }
        }

        return array_keys($ancestorIds);
    }

    /**
     * Copia las candidatas al árbol definitivo del plan. Los nodos se
     * insertan ordenados por ruta (la madre es prefijo de la hija) para
     * conocer su actividad_id antes de insertar a los descendientes.
     *
     * @param  Collection<int, ActividadCandidata>  $candidates
     * @param  list<int>  $candidateIdsToCopy
     * @param  array<int, int>  $activityByCandidateId
     */
    private function copyCandidateTree(
        DocumentoPlanificacion $document,
        PlanTrabajo $plan,
        $candidates,
        array $candidateIdsToCopy,
        array $activityByCandidateId,
    ): void {
        $toCopy = collect($candidateIdsToCopy)
            ->filter(fn (int $candidateId): bool => ! isset($activityByCandidateId[$candidateId])
                && $candidates[$candidateId] !== null)
            ->sortBy(fn (int $candidateId): array => [
                (string) ($candidates[$candidateId]->ruta ?? ''),
                $candidates[$candidateId]->orden ?? 0,
                $candidateId,
            ])
            ->values();

        $mapa = $this->mapaNodosEstructura($plan);
        $vistas = $this->actividadesExistentes($plan);
        $now = now();

        foreach ($toCopy as $candidateId) {
            $candidate = $candidates[$candidateId];

            // Los contenedores de la estructura fija (capítulos y grupos) ya
            // existen en el plan: la candidata se marca como generada y se
            // reutiliza esa fila en lugar de duplicarla.
            $contenedor = $this->contenedorDeEstructura($plan, $candidate, $mapa);

            if ($contenedor !== null) {
                $activityByCandidateId[$candidateId] = $contenedor->id;

                continue;
            }

            $resultado = $this->copiarUna($plan, $candidate, $mapa, $vistas, $now, $activityByCandidateId);

            if ($resultado['actividad_id'] !== null) {
                $activityByCandidateId[$candidateId] = $resultado['actividad_id'];
            }
        }

        foreach ($candidateIdsToCopy as $candidateId) {
            $activityId = $activityByCandidateId[$candidateId] ?? null;

            if ($activityId === null) {
                continue;
            }

            // Las candidatas que quedaron en revisión no se marcan como
            // generadas: siguen disponibles para decidir qué hacer con ellas.
            $estado = ActividadCandidata::query()
                ->whereKey($candidateId)
                ->value('estado');

            if ($estado === ActividadCandidata::ESTADO_REVISION) {
                continue;
            }

            DB::table('actividades_candidatas')
                ->where('id', $candidateId)
                ->update([
                    'estado' => ActividadCandidata::ESTADO_GENERADA,
                    'actividad_generada_id' => $activityId,
                    'updated_at' => $now,
                ]);
        }

        $this->copyOccurrences($document, $candidates, $candidateIdsToCopy, $activityByCandidateId);
    }

    /**
     * Copia una candidata suelta al plan. Devuelve el estado del intento para
     * que la acción de Filament pueda avisar al usuario.
     *
     * @param  array{
     *     capitulos: array<string, EstructuraPlanAnualNodo>,
     *     grupos: array<string, EstructuraPlanAnualNodo>,
     *     subgrupos: array<string, EstructuraPlanAnualNodo>,
     *     porId: array<int, EstructuraPlanAnualNodo>,
     *     porPadre: Collection<string, Collection<int, EstructuraPlanAnualNodo>>
     * }  $mapa
     * @param  array<string, int>  $vistas
     * @param  array<int, int>  $activityByCandidateId
     * @return array{copiada: bool, revisada: bool, actividad_id: int|null, mensaje: string}
     */
    private function copiarUna(
        PlanTrabajo $plan,
        ActividadCandidata $candidate,
        array $mapa,
        array &$vistas,
        $now,
        array $activityByCandidateId = [],
    ): array {
        $nodoDestino = $this->nodoDestino($candidate, $mapa);
        [$capituloDestino, $grupoDestino, $subgrupoDestino] = $this->etiquetasDestino($candidate, $nodoDestino);
        $parentActivityId = $this->parentActivityId($plan, $candidate, $mapa, $activityByCandidateId);

        if ($this->esHoja($candidate)) {
            $clave = $this->claveDuplicado(
                $parentActivityId,
                $capituloDestino,
                $grupoDestino,
                $subgrupoDestino,
                $candidate->actividad,
            );

            if (isset($vistas[$clave])) {
                $nota = sprintf(
                    'Actividad repetida en el plan destino (grupo «%s»). Ya existe «%s». Revísala antes de volver a incorporarla.',
                    $candidate->subgrupo ?: $candidate->grupo ?: 'sin grupo',
                    $candidate->actividad,
                );

                ActividadCandidata::query()->whereKey($candidate->id)->update([
                    'estado' => ActividadCandidata::ESTADO_REVISION,
                    'revision_nota' => $nota,
                    'updated_at' => $now,
                ]);
                $candidate->estado = ActividadCandidata::ESTADO_REVISION;
                $candidate->revision_nota = $nota;

                $this->ultimoResumen['revisadas']++;

                return [
                    'copiada' => false,
                    'revisada' => true,
                    'actividad_id' => $vistas[$clave],
                    'mensaje' => $nota,
                ];
            }
        }

        $activityId = DB::table('actividades')->insertGetId([
            'plan_trabajo_id' => $plan->id,
            'objetivo_id' => null,
            'capitulo' => $capituloDestino,
            'grupo' => $grupoDestino,
            'subgrupo' => $subgrupoDestino,
            'numero_fuente' => $candidate->numero_fuente,
            'actividad_padre' => $candidate->actividad_padre,
            'descripcion' => $candidate->actividad,
            'fecha_inicio' => $candidate->fecha_inicio?->toDateString(),
            'fecha_fin' => $candidate->fecha_fin?->toDateString(),
            'periodo' => $candidate->periodo,
            'indicador' => $candidate->indicador,
            'recursos' => $candidate->recursos,
            'observaciones' => $candidate->observaciones,
            'hora_inicio' => $candidate->hora_inicio,
            'hora_fin' => $candidate->hora_fin,
            'lugar' => $candidate->lugar_fuente,
            'dirige' => $candidate->dirige_texto,
            'participantes' => $candidate->participantes_texto,
            'responsable_id' => $candidate->responsable_id,
            'responsable_text' => $candidate->responsable,
            'estado' => 'pendiente',
            'tipo_modificacion' => null,
            'solo_lectura' => false,
            'parent_id' => $parentActivityId,
            'nivel' => $candidate->nivel,
            'ruta' => $candidate->ruta,
            'orden' => $candidate->orden,
            'datos_fuente' => $candidate->datos_fuente !== null
                ? json_encode($candidate->datos_fuente, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
                : null,
            'origen_actividad_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($this->esHoja($candidate)) {
            $vistas[$this->claveDuplicado(
                $parentActivityId,
                $capituloDestino,
                $grupoDestino,
                $subgrupoDestino,
                $candidate->actividad,
            )] = $activityId;
        }

        $this->ultimoResumen['copiadas']++;

        return [
            'copiada' => true,
            'revisada' => false,
            'actividad_id' => $activityId,
            'mensaje' => 'Actividad incorporada al plan.',
        ];
    }

    /**
     * Devuelve la actividad contenedora de la estructura fija que
     * corresponde a la candidata, o null si la candidata es una hoja o si no
     * hay coincidencia con la estructura canónica.
     */
    private function contenedorDeEstructura(PlanTrabajo $plan, ActividadCandidata $candidate, array $mapa): ?Actividad
    {
        $nodo = $this->nodoContenedor($candidate, $mapa);

        if ($nodo === null) {
            return null;
        }

        return Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('estructura_nodo_id', $nodo->id)
            ->where('solo_lectura', true)
            ->first();
    }

    /**
     * Nodo propio de un capítulo o grupo de la estructura canónica. Para las
     * actividades y tareas devuelve null: una hoja nunca debe confundirse con
     * un contenedor.
     */
    private function nodoContenedor(ActividadCandidata $candidate, array $mapa): ?EstructuraPlanAnualNodo
    {
        if ($candidate->categoria === 'chapter' || $candidate->nivel === 'capitulo') {
            $nombre = $candidate->actividad ?: $candidate->grupo;

            return $mapa['capitulos'][$this->clave($nombre)] ?? null;
        }

        if ($candidate->categoria === 'group' || $candidate->nivel === 'grupo') {
            $capitulo = $this->nodoCapitulo($candidate, $mapa);

            if ($capitulo === null) {
                return null;
            }

            $nodoPorRuta = $this->nodoGrupoEnRuta($candidate, $capitulo, $mapa);

            if ($nodoPorRuta !== null) {
                return $nodoPorRuta;
            }

            return $this->buscarNodoEnSubarbol(
                $capitulo,
                [$candidate->actividad ?: $candidate->subgrupo],
                $mapa,
            );
        }

        return null;
    }

    /**
     * Nodo de la estructura donde debe colgarse la candidata. Para una
     * actividad o tarea es su grupo o subgrupo de origen; si no se encuentra,
     * al menos queda dentro de su capítulo.
     */
    private function nodoDestino(ActividadCandidata $candidate, array $mapa): ?EstructuraPlanAnualNodo
    {
        $sourceNodeId = data_get($candidate->datos_fuente, 'target_node_id');
        $sourceNode = $sourceNodeId !== null
            ? ($mapa['porId'][(int) $sourceNodeId] ?? null)
            : null;

        if ($sourceNode instanceof EstructuraPlanAnualNodo
            && in_array($sourceNode->nivel, [
                EstructuraPlanAnualNodo::NIVEL_GRUPO,
                EstructuraPlanAnualNodo::NIVEL_SUBGRUPO,
            ], true)) {
            $sourceChapter = $sourceNode->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO
                ? $sourceNode->parent
                : $sourceNode->parent?->parent;

            if ($sourceChapter instanceof EstructuraPlanAnualNodo
                && $this->clave($sourceChapter->nombre) === $this->clave($candidate->grupo)) {
                return $sourceNode;
            }
        }

        $propio = $this->nodoContenedor($candidate, $mapa);

        if ($propio !== null) {
            return $propio;
        }

        $capitulo = $this->nodoCapitulo($candidate, $mapa);

        if ($capitulo === null) {
            return null;
        }

        $nodoPorRuta = $this->nodoGrupoEnRuta($candidate, $capitulo, $mapa);

        if ($nodoPorRuta !== null) {
            return $nodoPorRuta;
        }

        $nombres = array_values(array_filter([
            $candidate->subgrupo,
            $candidate->grupo,
        ], static fn (?string $nombre): bool => filled($nombre)));

        return $this->buscarNodoEnSubarbol($capitulo, $nombres, $mapa) ?? $capitulo;
    }

    private function nodoGrupoEnRuta(
        ActividadCandidata $candidate,
        EstructuraPlanAnualNodo $capitulo,
        array $mapa,
    ): ?EstructuraPlanAnualNodo {
        $routeSegments = explode('/', trim((string) $candidate->ruta, '/'));

        foreach ($mapa['porPadre']->get((string) $capitulo->id, collect()) as $group) {
            if ($group->nivel !== EstructuraPlanAnualNodo::NIVEL_GRUPO) {
                continue;
            }

            $clave = $this->clave($capitulo->nombre).'|'.$this->clave($group->nombre);
            $groups = $mapa['grupos'][$clave] ?? [];
            $segment = 'grupo-'.Str::slug($group->nombre);

            foreach ($routeSegments as $routeSegment) {
                $occurrence = match (true) {
                    $routeSegment === $segment => 1,
                    preg_match('/^'.preg_quote($segment, '/').'-([2-9]|[1-9][0-9]+)$/', $routeSegment, $matches) === 1 => (int) $matches[1],
                    default => null,
                };

                if ($occurrence !== null) {
                    return $groups[$occurrence - 1] ?? null;
                }
            }
        }

        return null;
    }

    private function nodoCapitulo(ActividadCandidata $candidate, array $mapa): ?EstructuraPlanAnualNodo
    {
        $nombre = $candidate->grupo
            ?: ($candidate->categoria === 'chapter' ? $candidate->actividad : null);

        if (! filled($nombre)) {
            return null;
        }

        return $mapa['capitulos'][$this->clave($nombre)] ?? null;
    }

    /**
     * Nombres de capítulo, grupo y subgrupo que debe llevar la actividad en el
     * plan. Se toman del nodo de estructura resuelto para no duplicar el
     * mismo nombre en «grupo» y «subgrupo».
     *
     * @return array{0: string|null, 1: string|null, 2: string|null}
     */
    private function etiquetasDestino(ActividadCandidata $candidate, ?EstructuraPlanAnualNodo $nodo): array
    {
        if ($nodo === null) {
            return [$candidate->grupo, $candidate->subgrupo, $candidate->subgrupo];
        }

        return match ($nodo->nivel) {
            EstructuraPlanAnualNodo::NIVEL_CAPITULO => [$nodo->nombre, null, null],
            EstructuraPlanAnualNodo::NIVEL_GRUPO => [
                $nodo->parent?->nombre ?? $candidate->grupo,
                $nodo->nombre,
                null,
            ],
            EstructuraPlanAnualNodo::NIVEL_SUBGRUPO => [
                $nodo->parent?->parent?->nombre ?? $candidate->grupo,
                $nodo->parent?->nombre,
                $nodo->nombre,
            ],
            default => [$candidate->grupo, $candidate->subgrupo, $candidate->subgrupo],
        };
    }

    /**
     * Busca el nodo más profundo del subárbol cuyo nombre coincida con alguno
     * de los indicados. Se usa para resolver grupos y subgrupos aunque el
     * documento no traiga el nombre del padre inmediato.
     *
     * @param  list<string>  $nombres
     */
    private function buscarNodoEnSubarbol(
        EstructuraPlanAnualNodo $raiz,
        array $nombres,
        array $mapa,
    ): ?EstructuraPlanAnualNodo {
        $claves = array_values(array_filter(array_map(
            fn (?string $nombre): string => $this->clave($nombre),
            $nombres,
        ), static fn (string $clave): bool => $clave !== ''));

        if ($claves === []) {
            return null;
        }

        $encontrado = null;
        $pendientes = [$raiz];

        while ($pendientes !== []) {
            $nodo = array_shift($pendientes);

            foreach ($mapa['porPadre']->get((string) $nodo->id, collect()) as $hijo) {
                if (in_array($this->clave($hijo->nombre), $claves, true)) {
                    $encontrado = $hijo;
                }

                $pendientes[] = $hijo;
            }
        }

        return $encontrado;
    }

    /**
     * @param  array<int, int>  $activityByCandidateId
     */
    private function parentActivityId(
        PlanTrabajo $plan,
        ActividadCandidata $candidate,
        array $mapa,
        array $activityByCandidateId,
    ): ?int {
        if ($candidate->parent_id !== null) {
            if (isset($activityByCandidateId[$candidate->parent_id])) {
                return $activityByCandidateId[$candidate->parent_id];
            }

            // En el agregado manual el padre puede haberse incorporado antes:
            // la candidata guarda la actividad que generó.
            $generada = ActividadCandidata::query()
                ->whereKey($candidate->parent_id)
                ->value('actividad_generada_id');

            if ($generada !== null) {
                return (int) $generada;
            }
        }

        // Un contenedor no se cuelga de sí mismo: si no se reutilizó antes es
        // porque no forma parte de la estructura fija.
        if (in_array($candidate->categoria, ['chapter', 'group'], true)
            || in_array($candidate->nivel, ['capitulo', 'grupo'], true)) {
            return null;
        }

        $nodo = $this->nodoDestino($candidate, $mapa);

        if ($nodo === null) {
            return null;
        }

        return Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('estructura_nodo_id', $nodo->id)
            ->where('solo_lectura', true)
            ->value('id');
    }

    /**
     * @return array{
     *     capitulos: array<string, EstructuraPlanAnualNodo>,
     *     grupos: array<string, list<EstructuraPlanAnualNodo>>,
     *     subgrupos: array<string, EstructuraPlanAnualNodo>,
     *     porId: array<int, EstructuraPlanAnualNodo>,
     *     porPadre: Collection<string, Collection<int, EstructuraPlanAnualNodo>>
     * }
     */
    private function mapaNodosEstructura(PlanTrabajo $plan): array
    {
        $nodos = EstructuraPlanAnualNodo::query()
            ->activos()
            ->availableForPlan($plan)
            ->with('parent.parent')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $capitulos = [];
        $grupos = [];
        $subgrupos = [];

        foreach ($nodos as $nodo) {
            if ($nodo->nivel === EstructuraPlanAnualNodo::NIVEL_CAPITULO) {
                $capitulos[$this->clave($nodo->nombre)] = $nodo;

                continue;
            }

            if ($nodo->parent === null) {
                continue;
            }

            $clavePadre = $this->clave($nodo->parent->nombre).'|'.$this->clave($nodo->nombre);

            if ($nodo->nivel === EstructuraPlanAnualNodo::NIVEL_GRUPO) {
                $grupos[$clavePadre][] = $nodo;
            } elseif ($nodo->nivel === EstructuraPlanAnualNodo::NIVEL_SUBGRUPO) {
                $subgrupos[$clavePadre] = $nodo;
            }
        }

        return [
            'capitulos' => $capitulos,
            'grupos' => $grupos,
            'subgrupos' => $subgrupos,
            'porId' => $nodos->keyBy('id')->all(),
            'porPadre' => $nodos->groupBy(
                static fn (EstructuraPlanAnualNodo $nodo): string => (string) ($nodo->parent_id ?? ''),
            ),
        ];
    }

    /**
     * Actividades que ya viven en el plan, indexadas por «padre|descripción»
     * para detectar repeticiones en el mismo grupo o subgrupo.
     *
     * @return array<string, int>
     */
    private function actividadesExistentes(PlanTrabajo $plan): array
    {
        $existentes = [];

        Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->select(['id', 'parent_id', 'capitulo', 'grupo', 'subgrupo', 'descripcion'])
            ->orderBy('id')
            ->chunk(1000, function (Collection $actividades) use (&$existentes): void {
                foreach ($actividades as $actividad) {
                    $existentes[$this->claveDuplicado(
                        $actividad->parent_id,
                        $actividad->capitulo,
                        $actividad->grupo,
                        $actividad->subgrupo,
                        $actividad->descripcion,
                    )] = $actividad->id;
                }
            });

        return $existentes;
    }

    /**
     * Clave de duplicado: la misma descripción dentro del mismo grupo o
     * subgrupo del plan destino. Cuando no hay actividad padre (la estructura
     * canónica aún no se materializó) el grupo se identifica por sus nombres.
     */
    private function claveDuplicado(
        ?int $parentId,
        ?string $capitulo,
        ?string $grupo,
        ?string $subgrupo,
        ?string $descripcion,
    ): string {
        $grupoClave = $parentId !== null
            ? 'padre-'.$parentId
            : 'grupo-'.strtolower(trim((string) $capitulo)).'|'.strtolower(trim((string) $grupo)).'|'.strtolower(trim((string) $subgrupo));

        return $grupoClave.'|'.$this->clave($descripcion);
    }

    private function clave(?string $texto): string
    {
        $normalizado = mb_strtolower(trim((string) $texto));

        $normalizado = strtr($normalizado, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
        ]);

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $normalizado));
    }

    private function esHoja(ActividadCandidata $candidate): bool
    {
        return in_array($candidate->categoria, ['activity', 'task'], true)
            || in_array($candidate->nivel, ['actividad', 'subactividad'], true);
    }

    /**
     * Copia las ocurrencias de las candidatas copiadas. Los contenedores
     * (capítulos y grupos) no traen ocurrencias propias, y las actividades
     * que ya tenían ocurrencias de una generación anterior no se duplican.
     *
     * @param  Collection<int, ActividadCandidata>  $candidates
     * @param  list<int>  $candidateIdsToCopy
     * @param  array<int, int>  $activityByCandidateId
     */
    private function copyOccurrences(
        DocumentoPlanificacion $document,
        $candidates,
        array $candidateIdsToCopy,
        array $activityByCandidateId,
    ): void {
        $activityIdsWithOccurrences = DB::table('actividad_ocurrencias')
            ->whereIn('actividad_id', array_values(array_intersect_key($activityByCandidateId, array_flip($candidateIdsToCopy))))
            ->distinct()
            ->pluck('actividad_id')
            ->flip()
            ->all();

        $occurrenceRows = [];

        foreach ($candidateIdsToCopy as $candidateId) {
            $candidate = $candidates[$candidateId] ?? null;
            $activityId = $activityByCandidateId[$candidateId] ?? null;

            if ($candidate === null
                || $candidate->estado === ActividadCandidata::ESTADO_REVISION
                || $activityId === null
                || isset($activityIdsWithOccurrences[$activityId])) {
                continue;
            }

            foreach ($candidate->ocurrencias as $occurrence) {
                if (! checkdate($occurrence->mes, $occurrence->dia_inicio, $document->anio)) {
                    continue;
                }

                $endDate = null;

                if ($occurrence->dia_fin !== null && $occurrence->dia_fin > $occurrence->dia_inicio) {
                    if (! checkdate($occurrence->mes, $occurrence->dia_fin, $document->anio)) {
                        continue;
                    }

                    $endDate = sprintf('%04d-%02d-%02d', $document->anio, $occurrence->mes, $occurrence->dia_fin);
                }

                $occurrenceRows[] = [
                    'actividad_id' => $activityId,
                    'fecha_inicio' => sprintf('%04d-%02d-%02d', $document->anio, $occurrence->mes, $occurrence->dia_inicio),
                    'fecha_fin' => $endDate,
                    'hora_inicio' => $candidate->hora_inicio,
                    'hora_fin' => $candidate->hora_fin,
                    'lugar' => $candidate->lugar_fuente,
                    'estado' => 'pendiente',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        foreach (array_chunk($occurrenceRows, self::INSERT_CHUNK_SIZE) as $chunk) {
            DB::table('actividad_ocurrencias')->insert($chunk);
        }
    }
}
