<?php

namespace App\Filament\Resources\DocumentoPlanificacions\Pages;

use App\Filament\Resources\ActividadCandidatas\ActividadCandidataResource;
use App\Filament\Resources\DocumentoPlanificacions\DocumentoPlanificacionResource;
use App\Filament\Resources\PlanAnualesGenerales\PlanAnualGeneralResource;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\DocumentPreviewText;
use App\Services\GenerateAnnualGeneralPlan;
use App\Services\PurgeDocumentoPlanificacion;
use App\Services\SearchCandidatesInColumn;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;
use Illuminate\Support\Collection;
use Throwable;

class ViewDocumentoPlanificacion extends ViewRecord
{
    protected static string $resource = DocumentoPlanificacionResource::class;

    protected string $view = 'filament.resources.documento-planificacions.pages.vista-documento';

    protected Width|string|null $maxContentWidth = Width::Full;

    /**
     * Palabra o palabras a buscar. Se separan con comas para buscar varias
     * frases a la vez, igual que en el resto del sistema.
     */
    public string $busqueda = '';

    /**
     * Columna elegida por el usuario: actividad, objetivo, grupo, subgrupo…
     */
    public string $columna = SearchCandidatesInColumn::TODAS;

    /**
     * Plan Anual RHD elegido para migrar las coincidencias.
     */
    public ?int $plan_destino_id = null;

    /**
     * Se activa cuando el guardado terminó y el documento confidencial ya se
     * destruyó: la ventana deja de bloquear el cierre de la pestaña.
     */
    public bool $importacionFinalizada = false;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->plan_destino_id = PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->orderByDesc('anio')
            ->value('id');
    }

    public function getDocument(): DocumentoPlanificacion
    {
        return $this->getRecord();
    }

    /**
     * La importación efímera caduca por sí sola si el usuario abandona la
     * pestaña. Al volver a entrar después de la hora límite, el documento ya
     * no existe y la ruta debe responder 404 en lugar de mostrar un registro
     * que el comando de limpieza aún no ha borrado.
     */
    public function mountCanAuthorizeAccess(): void
    {
        $record = $this->record instanceof DocumentoPlanificacion
            ? $this->record
            : $this->resolveRecord($this->record ?? 0);

        $this->purgarSiCaducada($record);

        abort_unless($this->vigente($record), 404);
        abort_unless(static::canAccess(['record' => $record]), 403);
    }

    public function hydrateCanAuthorizeAccess(): void
    {
        $record = $this->getRecord();

        $this->purgarSiCaducada($record);

        abort_unless($this->vigente($record), 404);
        abort_unless(static::canAccess(['record' => $record]), 403);
    }

    private function purgarSiCaducada(DocumentoPlanificacion $document): void
    {
        if (! $this->getIsExpired()) {
            return;
        }

        app(PurgeDocumentoPlanificacion::class)->purge($document);
    }

    private function vigente(DocumentoPlanificacion $document): bool
    {
        return ! $document->esEfimero()
            || $document->expira_en === null
            || $document->expira_en->isFuture();
    }

    /**
     * @return array{
     *     disponible: bool,
     *     lineas: list<string>,
     *     total_lineas: int,
     *     recortado: bool,
     *     mensaje: string|null
     * }
     */
    public function getPreview(): array
    {
        return app(DocumentPreviewText::class)->previsualizar($this->getDocument());
    }

    /**
     * Texto de la previsualización con las coincidencias resaltadas. El
     * resaltado se resuelve en el servidor para que se mantenga al buscar de
     * nuevo sin depender de JavaScript.
     *
     * @return list<string>
     */
    public function getPreviewLinesHtml(): array
    {
        $preview = $this->getPreview();

        if (! $preview['disponible']) {
            return [];
        }

        $patron = $this->patronResaltado();

        if ($patron === null) {
            return array_map(static fn (string $linea): string => e($linea), $preview['lineas']);
        }

        return array_map(function (string $linea) use ($patron): string {
            $partes = preg_split($patron, $linea, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$linea];

            $html = '';

            foreach ($partes as $indice => $parte) {
                $html .= $indice % 2 === 1
                    ? '<mark class="rounded bg-amber-200 px-0.5 text-gray-900">'.e($parte).'</mark>'
                    : e($parte);
            }

            return $html;
        }, $preview['lineas']);
    }

    /**
     * Expresión regular que ignora mayúsculas y acentos, igual que la
     * búsqueda, para que «refineria» resalte «Refinería».
     */
    private function patronResaltado(): ?string
    {
        $terminos = collect(preg_split('/[,;]+/u', trim($this->busqueda)) ?: [])
            ->map(fn (string $termino): string => trim($termino))
            ->filter()
            ->values();

        if ($terminos->isEmpty()) {
            return null;
        }

        $equivalencias = [
            'a' => '[aáàäâ]',
            'e' => '[eéèëê]',
            'i' => '[iíìïî]',
            'o' => '[oóòöô]',
            'u' => '[uúùüû]',
            'n' => '[nñ]',
            'c' => '[cç]',
        ];

        $partes = [];

        foreach ($terminos as $termino) {
            $caracteres = preg_split('//u', mb_strtolower($termino), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $regex = '';

            foreach ($caracteres as $caracter) {
                $regex .= $equivalencias[$caracter] ?? preg_quote($caracter, '/');
            }

            if ($regex !== '') {
                $partes[] = $regex;
            }
        }

        return $partes === [] ? null : '/('.implode('|', $partes).')/iu';
    }

    /**
     * Coincidencias de la búsqueda en la columna elegida.
     *
     * @return Collection<int, ActividadCandidata>
     */
    public function getMatches(): Collection
    {
        if (trim($this->busqueda) === '') {
            return new Collection;
        }

        return app(SearchCandidatesInColumn::class)->buscar(
            $this->getDocument(),
            $this->columna,
            $this->busqueda,
        );
    }

    public function getMatchCount(): int
    {
        if (trim($this->busqueda) === '') {
            return 0;
        }

        return app(SearchCandidatesInColumn::class)->contar(
            $this->getDocument(),
            $this->columna,
            $this->busqueda,
        );
    }

    public function getSearchableColumns(): array
    {
        return SearchCandidatesInColumn::COLUMNAS;
    }

    /**
     * @return array<int, array{id: int, etiqueta: string}>
     */
    public function getPlanOptions(): array
    {
        return PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->orderByDesc('anio')
            ->get()
            ->map(fn (PlanTrabajo $plan): array => [
                'id' => $plan->id,
                'etiqueta' => "Plan Anual RHD {$plan->anio} · {$plan->estado}",
            ])
            ->all();
    }

    /**
     * Marca todas las coincidencias de la búsqueda actual (sin importar la
     * paginación) y deja que el usuario las apruebe o las revise.
     */
    public function marcarCoincidencias(): void
    {
        $this->autorizar();

        if (trim($this->busqueda) === '') {
            $this->avisar('Escribe una palabra para buscar.', 'warning');

            return;
        }

        $search = app(SearchCandidatesInColumn::class);
        $ids = $search->ids($this->getDocument(), $this->columna, $this->busqueda);

        if ($ids === []) {
            $this->avisar('No se encontraron coincidencias con esa búsqueda.', 'warning');

            return;
        }

        $marcadas = ActividadCandidata::query()
            ->whereIn('id', $ids)
            ->where('estado', '!=', ActividadCandidata::ESTADO_GENERADA)
            ->whereIn('categoria', ['activity', 'task', 'chapter', 'group'])
            ->update([
                'seleccionada' => true,
                'seleccion' => 'manual',
                'updated_at' => now(),
            ]);

        $this->avisar(
            'Coincidencias marcadas',
            sprintf('Se marcaron %d actividades de la columna «%s».', $marcadas, $this->nombreColumna()),
            'success',
        );
    }

    /**
     * Migra las coincidencias al plan elegido. Las actividades repetidas en
     * el mismo grupo o subgrupo no se copian: quedan en estado «revisión».
     */
    public function migrarCoincidencias(): void
    {
        $this->autorizar();

        if (trim($this->busqueda) === '') {
            $this->avisar('Escribe una palabra para buscar.', 'warning');

            return;
        }

        $plan = PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->find($this->plan_destino_id);

        if (! $plan instanceof PlanTrabajo) {
            $this->avisar('Elige el Plan Anual RHD de destino.', 'warning');

            return;
        }

        $coincidencias = ActividadCandidata::query()
            ->whereIn('id', app(SearchCandidatesInColumn::class)->ids(
                $this->getDocument(),
                $this->columna,
                $this->busqueda,
            ))
            ->where('estado', '!=', ActividadCandidata::ESTADO_GENERADA)
            ->with(['parent', 'ocurrencias'])
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        if ($coincidencias->isEmpty()) {
            $this->avisar('No se encontraron coincidencias con esa búsqueda.', 'warning');

            return;
        }

        $service = app(GenerateAnnualGeneralPlan::class);
        $copiadas = 0;
        $revisadas = 0;
        $omitidas = 0;

        foreach ($coincidencias as $candidate) {
            if ($candidate->estado === ActividadCandidata::ESTADO_GENERADA) {
                continue;
            }

            if (! in_array($candidate->categoria, ['activity', 'task', 'chapter', 'group'], true)) {
                $omitidas++;

                continue;
            }

            if ($candidate->estado !== ActividadCandidata::ESTADO_APROBADA) {
                $candidate->update([
                    'estado' => ActividadCandidata::ESTADO_APROBADA,
                    'seleccionada' => true,
                    'revisado_por' => auth()->id(),
                    'revisado_en' => now(),
                ]);
            }

            $resultado = $service->agregarManual($candidate, $plan, auth()->user());

            if ($resultado['copiada']) {
                $copiadas++;
            } elseif ($resultado['revisada']) {
                $revisadas++;
            } else {
                $omitidas++;
            }
        }

        $mensaje = sprintf(
            'Al plan %d: %d actividades incorporadas, %d en revisión por repetidas, %d omitidas.',
            $plan->anio,
            $copiadas,
            $revisadas,
            $omitidas,
        );

        Notification::make()
            ->title('Coincidencias migradas al Plan Anual RHD')
            ->body($mensaje.($revisadas > 0 ? ' Las repetidas quedaron en «revisión» para que decidas qué hacer con ellas.' : ''))
            ->status($revisadas > 0 ? 'warning' : 'success')
            ->actions([
                Action::make('ver_plan')
                    ->label('Ver plan')
                    ->button()
                    ->url(PlanAnualGeneralResource::getUrl('edit', ['record' => $plan])),
                Action::make('ver_candidatas')
                    ->label('Ver candidatas')
                    ->button()
                    ->color('gray')
                    ->url(ActividadCandidataResource::getUrl('index', [
                        'filters' => [
                            'documento_planificacion_id' => ['value' => $this->getDocument()->id],
                        ],
                    ]))
                    ->visible(fn (): bool => ! $this->getDocument()->esEfimero()),
            ])
            ->send();
    }

    /**
     * Agrega una sola actividad al plan elegido, sin pasar por la búsqueda.
     */
    public function agregarActividad(int $candidateId): void
    {
        $this->autorizar();

        $candidate = ActividadCandidata::query()->find($candidateId);

        if (! $candidate instanceof ActividadCandidata) {
            return;
        }

        if (! in_array($candidate->categoria, ['activity', 'task', 'chapter', 'group'], true)) {
            $this->avisar(
                'No se puede planificar',
                'Solo se pueden agregar al plan actividades, tareas, capítulos y grupos. Las notas del documento no se planifican.',
                'warning',
            );

            return;
        }

        $plan = PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->find($this->plan_destino_id);

        if (! $plan instanceof PlanTrabajo) {
            $this->avisar('Elige el Plan Anual RHD de destino.', 'warning');

            return;
        }

        $resultado = app(GenerateAnnualGeneralPlan::class)
            ->agregarManual($candidate, $plan, auth()->user());

        $this->avisar(
            $resultado['revisada'] ? 'Actividad repetida' : 'Actividad agregada',
            $resultado['mensaje'],
            $resultado['revisada'] ? 'warning' : 'success',
        );
    }

    /**
     * Marca o desmarca una actividad de la lista de coincidencias.
     */
    public function toggleSeleccion(int $recordId, bool $state): void
    {
        $this->autorizar();

        $candidate = ActividadCandidata::query()->find($recordId);

        if (! $candidate instanceof ActividadCandidata) {
            return;
        }

        if ($candidate->estado === ActividadCandidata::ESTADO_GENERADA) {
            return;
        }

        if (! in_array($candidate->categoria, ['activity', 'task', 'chapter', 'group'], true)) {
            return;
        }

        $candidate->update([
            'seleccionada' => $state,
            'seleccion' => $state ? 'manual' : 'no',
        ]);
    }

    /**
     * Guarda el plan y destruye la importación confidencial. Es el único punto
     * del flujo donde el archivo, las candidatas y el registro desaparecen.
     */
    public function guardarImportacionEfimera(?int $planId = null)
    {
        $this->autorizar();

        $document = $this->getDocument();

        abort_unless($document->esEfimero(), 422);

        if ($document->estado === DocumentoPlanificacion::ESTADO_PROCESANDO) {
            $this->avisar(
                'El documento todavía se está analizando',
                'Espera a que termine el análisis antes de guardar.',
                'warning',
            );

            return;
        }

        $destination = filled($planId)
            ? PlanTrabajo::query()->where('tipo', PlanTrabajo::TIPO_GENERAL)->find($planId)
            : null;

        if (filled($planId) && ! $destination instanceof PlanTrabajo) {
            $this->avisar('Elige un Plan Anual RHD válido.', 'warning');

            return;
        }

        // Lo marcado en la ventana se incorpora al plan: el usuario escoge
        // actividades casándolas y luego pulsa guardar.
        $this->marcarSeleccionadasComoAprobadas($document);

        $plan = app(GenerateAnnualGeneralPlan::class)->generate($document, auth()->user(), $destination);

        $resumen = app(GenerateAnnualGeneralPlan::class)->ultimoResumen;
        $revisadas = (int) ($resumen['revisadas'] ?? 0);
        $copiadas = (int) ($resumen['copiadas'] ?? 0);

        try {
            app(PurgeDocumentoPlanificacion::class)->purge($document);
        } catch (Throwable $exception) {
            // El plan ya quedó generado; si el archivo no se pudo borrar se
            // avisa sin mostrar rutas ni contenido.
            Notification::make()
                ->title('Plan generado, pero no se pudo borrar el documento')
                ->body('El plan quedó guardado. El archivo confidencial no se pudo eliminar; vuelve a intentar la limpieza o contacta al administrador.')
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        $this->importacionFinalizada = true;

        Notification::make()
            ->title("Plan Anual RHD {$plan->anio} guardado")
            ->body(sprintf(
                '%d actividades incorporadas.%s El documento confidencial se eliminó sin dejar rastro.',
                $copiadas,
                $revisadas > 0 ? " {$revisadas} ya existían en el mismo grupo o subgrupo y quedaron en revisión." : '',
            ))
            ->status($revisadas > 0 ? 'warning' : 'success')
            ->actions([
                Action::make('ver_plan')
                    ->label('Ver plan')
                    ->button()
                    ->url(PlanAnualGeneralResource::getUrl('edit', ['record' => $plan])),
            ])
            ->send();

        return redirect(PlanAnualGeneralResource::getUrl('edit', ['record' => $plan]));
    }

    /**
     * Elimina la importación confidencial sin generar el plan, para cuando el
     * usuario decide abandonar el trabajo.
     */
    public function descartarImportacionEfimera(): void
    {
        $this->autorizar();

        $document = $this->getDocument();

        abort_unless($document->esEfimero(), 422);

        app(PurgeDocumentoPlanificacion::class)->purge($document);

        $this->importacionFinalizada = true;

        $this->redirect(static::getResource()::getUrl('index'));
    }

    /**
     * Un import efímero caducado se limpia al vuelo: no tiene sentido
     * conservarlo hasta que corra el comando programado.
     */
    public function getIsExpired(): bool
    {
        $document = $this->getDocument();

        return $document->esEfimero()
            && $document->expira_en !== null
            && $document->expira_en->isPast();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('descartarImportacion')
                ->label('Descartar y borrar documento')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->visible(fn (): bool => $this->getDocument()->esEfimero())
                ->requiresConfirmation()
                ->modalHeading('Descartar importación confidencial')
                ->modalDescription('Se eliminarán el archivo, las candidatas y el registro. Las actividades que ya hayas guardado en el plan se conservan.')
                ->modalSubmitActionLabel('Sí, borrar todo')
                ->action(fn (): mixed => $this->descartarImportacionEfimera()),
            Action::make('verActividades')
                ->label('Ver todas las actividades')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('gray')
                ->visible(fn (): bool => ! $this->getDocument()->esEfimero())
                ->url(fn (): string => ActividadCandidataResource::getUrl('index', [
                    'filters' => [
                        'documento_planificacion_id' => ['value' => $this->getRecord()->id],
                    ],
                ])),
        ];
    }

    /**
     * Deja en «aprobada» y seleccionada toda candidata marcada por el usuario
     * que todavía no se haya incorporado al plan. Las que ya están en el plan
     * no se tocan.
     */
    private function marcarSeleccionadasComoAprobadas(DocumentoPlanificacion $document): void
    {
        ActividadCandidata::query()
            ->where('documento_planificacion_id', $document->id)
            ->where('seleccionada', true)
            ->whereNull('actividad_generada_id')
            ->whereIn('categoria', ['activity', 'task', 'chapter', 'group'])
            ->update([
                'estado' => ActividadCandidata::ESTADO_APROBADA,
                'seleccion' => 'manual',
                'revisado_por' => auth()->id(),
                'revisado_en' => now(),
                'updated_at' => now(),
            ]);
    }

    private function nombreColumna(): string
    {
        return SearchCandidatesInColumn::COLUMNAS[$this->columna] ?? 'Actividad o tarea';
    }

    private function autorizar(): void
    {
        $document = $this->getDocument();

        if ($this->getIsExpired()) {
            app(PurgeDocumentoPlanificacion::class)->purge($document);

            abort(404);
        }

        $user = auth()->user();

        abort_unless(
            $user instanceof User
                && $user->hasRole('administrador')
                && $user->can('update_actividad_candidata'),
            403,
        );
    }

    private function avisar(string $titulo, string $cuerpo, string $tipo = 'warning'): void
    {
        Notification::make()
            ->title($titulo)
            ->body($cuerpo)
            ->status($tipo)
            ->send();
    }
}
