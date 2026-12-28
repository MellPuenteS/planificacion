<x-filament-panels::page>
    @php
        $document = $this->getDocument();
        $preview = $this->getPreview();
        $matches = $this->getMatches();
        $matchCount = $this->getMatchCount();
        $planOptions = $this->getPlanOptions();
        $columnas = $this->getSearchableColumns();
        $terminos = collect(preg_split('/[,;]+/u', trim($this->busqueda)) ?: [])
            ->map(fn (string $termino): string => trim($termino))
            ->filter()
            ->values();
        $esEfimero = $document->esEfimero();
    @endphp

    @push('scripts')
        @if($esEfimero)
            <script>
                (function () {
                    window.__documentoConfidencialActivo = @json(! $this->importacionFinalizada);

                    window.addEventListener('beforeunload', function (event) {
                        if (! window.__documentoConfidencialActivo) {
                            return;
                        }

                        event.preventDefault();
                        event.returnValue = '';
                    });

                    document.addEventListener('livewire:navigated', function () {
                        if (window.__documentoConfidencialActivo) {
                            return;
                        }

                        window.__documentoConfidencialActivo = false;
                    });

                    document.addEventListener('livewire:update', function (event) {
                        var component = event.detail || {};
                        var finalizado = component.snapshot
                            ? component.snapshot.data.importacionFinalizada
                            : null;

                        if (finalizado === true) {
                            window.__documentoConfidencialActivo = false;
                        }
                    });
                })();
            </script>
        @else
            <script>
                window.__documentoConfidencialActivo = false;
            </script>
        @endif
    @endpush

    <div
        class="space-y-6"
        @if($esEfimero)
            x-data="{
                confirmarGuardado() {
                    const mensaje = 'Se guardarán en el Plan Anual RHD las actividades que ya incorporaste y luego se eliminará el documento confidencial sin dejar rastro. ¿Continuar?';

                    if (window.confirm(mensaje)) {
                        window.__documentoConfidencialActivo = true;
                        this.$wire.guardarImportacionEfimera($wire.plan_destino_id);
                    }
                },
                confirmarDescarte() {
                    const mensaje = 'Se eliminarán el archivo, las candidatas y el registro del documento. ¿Continuar?';

                    if (window.confirm(mensaje)) {
                        this.$wire.descartarImportacionEfimera();
                    }
                },
            }"
        @endif
    >
        @if($esEfimero)
            {{-- Aviso de confidencialidad: la pestaña no se puede cerrar sin confirmar. --}}
            <div class="flex flex-col gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 md:flex-row md:items-center md:justify-between dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-500 text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4" aria-hidden="true">
                            <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 6a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <p>
                        <strong>Documento confidencial.</strong>
                        No cierres esta pestaña mientras trabajas: el navegador te pedirá confirmación.
                        Al pulsar <em>Guardar plan y borrar documento</em> el archivo, las candidatas y el registro se eliminan
                        de forma automática y no queda rastro del documento.
                    </p>
                </div>
                @if($document->expira_en !== null)
                    <span class="shrink-0 text-xs font-medium">
                        Se limpia solo si abandonas a las {{ $document->expira_en->format('H:i') }}.
                    </span>
                @endif
            </div>
        @endif

        {{-- Datos generales del documento --}}
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Documento</p>
                <p class="mt-1 text-lg font-semibold">{{ $document->nombre }}</p>
            </div>
            <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Año del plan</p>
                <p class="mt-1 text-lg font-semibold">{{ $document->anio }}</p>
            </div>
            <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Candidatas</p>
                <p class="mt-1 text-lg font-semibold">{{ $document->actividadesCandidatas()->count() }}</p>
            </div>
            <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Archivo original</p>
                <p class="mt-1 text-lg font-semibold">
                    @if($preview['disponible'])
                        <a href="{{ route('documento-planificacion.archivo', $document) }}"
                           target="_blank"
                           class="text-primary-600 underline hover:no-underline">Ver original</a>
                    @else
                        <span class="text-gray-500">No disponible</span>
                    @endif
                </p>
            </div>
        </div>

        {{-- Buscador --}}
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
            <div class="flex flex-col gap-3 md:flex-row md:items-end">
                <div class="flex-1">
                    <label for="busqueda" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Buscar en el documento
                    </label>
                    <input
                        id="busqueda"
                        type="search"
                        wire:model.live.debounce.400ms="busqueda"
                        placeholder="Escribe una palabra o varias frases separadas por comas…"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                    >
                </div>

                <div>
                    <label for="columna" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Buscar en la columna
                    </label>
                    <select
                        id="columna"
                        wire:model.live="columna"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 md:w-64"
                    >
                        @foreach($columnas as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="plan_destino_id" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Migrar al Plan Anual RHD
                    </label>
                    <select
                        id="plan_destino_id"
                        wire:model="plan_destino_id"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 md:w-72"
                    >
                        <option value="">— Selecciona un plan —</option>
                        @foreach($planOptions as $plan)
                            <option value="{{ $plan['id'] }}">{{ $plan['etiqueta'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    wire:click="marcarCoincidencias"
                    class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white hover:bg-amber-600"
                >
                    Marcar {{ $matchCount }} coincidencias
                </button>

                <button
                    type="button"
                    wire:click="migrarCoincidencias"
                    wire:loading.attr="disabled"
                    wire:target="migrarCoincidencias"
                    @if($matchCount === 0 || blank($this->plan_destino_id))
                        disabled
                        title="Escribe una búsqueda con resultados y elige un plan de destino"
                    @endif
                    class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 disabled:opacity-50"
                >
                    Guardar filas completas ({{ $matchCount }}) en el plan
                </button>

                @if($esEfimero)
                    <button
                        type="button"
                        x-on:click="confirmarGuardado"
                        wire:loading.attr="disabled"
                        wire:target="guardarImportacionEfimera"
                        @if($document->estado === \App\Models\DocumentoPlanificacion::ESTADO_PROCESANDO)
                            disabled
                            title="Espera a que termine el análisis"
                        @endif
                        class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-50"
                    >
                        Guardar plan y borrar documento
                    </button>
                @endif

                @if($terminos->isNotEmpty())
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        Coincidencias en «{{ $columnas[$this->columna] ?? 'Actividad' }}»:
                        <strong>{{ $matchCount }}</strong>
                    </span>
                @endif
            </div>

            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                La columna elegida se aplica a las filas guardadas del documento. «Guardar filas completas» copia todos los
                datos de cada fila (objetivo, actividad, fechas, lugar, dirige, participantes, indicador, recursos y
                observaciones) dentro del capítulo, grupo o subgrupo de donde nace.
                @if($esEfimero)
                    Con <strong>Guardar plan y borrar documento</strong> se guardan las actividades que ya incorporaste y
                    después se elimina todo rastro del archivo original.
                @endif
            </p>
        </div>

        {{-- Coincidencias --}}
        @if($terminos->isNotEmpty())
            <div class="rounded-lg bg-white shadow dark:bg-gray-800">
                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                    <h3 class="text-lg font-semibold">Coincidencias en la tabla de candidatas</h3>
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        @if($matchCount > $matches->count())
                            Mostrando {{ $matches->count() }} de {{ $matchCount }}
                        @else
                            {{ $matches->count() }} mostradas
                        @endif
                    </span>
                </div>

                @if($matches->isEmpty())
                    <p class="px-4 py-6 text-sm text-gray-500 dark:text-gray-400">
                        No se encontraron coincidencias para «{{ $this->busqueda }}» en la columna elegida.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Marcar</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Capítulo / Grupo</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Actividad o tarea</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Estado</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($matches as $candidate)
                                    @php
                                        $planificable = in_array($candidate->categoria, ['activity', 'task', 'chapter', 'group'], true);
                                    @endphp
                                    <tr wire:key="match-{{ $candidate->id }}">
                                        <td class="px-4 py-3">
                                            @if($planificable)
                                                <input
                                                    type="checkbox"
                                                    @checked($candidate->seleccionada)
                                                    x-on:change="$wire.toggleSeleccion({{ $candidate->id }}, $event.target.checked)"
                                                    class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                                >
                                            @else
                                                <span class="text-xs text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            <span class="block font-medium">{{ $candidate->grupo ?: '—' }}</span>
                                            <span class="block text-gray-500 dark:text-gray-400">{{ $candidate->subgrupo ?: '—' }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            {{ $candidate->actividad }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium
                                                @if($candidate->estado === \App\Models\ActividadCandidata::ESTADO_APROBADA) bg-green-100 text-green-800
                                                @elseif($candidate->estado === \App\Models\ActividadCandidata::ESTADO_GENERADA) bg-blue-100 text-blue-800
                                                @elseif($candidate->estado === \App\Models\ActividadCandidata::ESTADO_REVISION) bg-amber-100 text-amber-800
                                                @else bg-gray-100 text-gray-700 @endif">
                                                {{ $candidate->estado }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm">
                                            @if(! $planificable)
                                                <span class="text-gray-400">No planificable</span>
                                            @elseif($candidate->estado === \App\Models\ActividadCandidata::ESTADO_GENERADA)
                                                <span class="text-gray-400">Ya está en un plan</span>
                                            @else
                                                <button
                                                    type="button"
                                                    wire:click="agregarActividad({{ $candidate->id }})"
                                                    class="font-medium text-primary-600 hover:underline"
                                                >
                                                    Guardar fila completa
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr wire:key="detalle-{{ $candidate->id }}" class="bg-gray-50/70 dark:bg-gray-900/40">
                                        <td colspan="5" class="px-4 pb-3">
                                            <details>
                                                <summary class="cursor-pointer text-xs font-medium text-primary-600 dark:text-primary-400">
                                                    Ver todos los datos de la fila
                                                </summary>
                                                <div class="mt-2 grid gap-3 text-xs text-gray-700 dark:text-gray-300 md:grid-cols-2 xl:grid-cols-3">
                                                    @foreach([
                                                        'Objetivo' => $candidate->objetivo,
                                                        'Número de origen' => $candidate->numero_fuente,
                                                        'Actividad padre' => $candidate->actividad_padre,
                                                        'Lugar' => $candidate->lugar_fuente,
                                                        'Fecha inicial' => $candidate->fecha_inicio?->format('d/m/Y'),
                                                        'Fecha final' => $candidate->fecha_fin?->format('d/m/Y'),
                                                        'Período' => $candidate->periodo,
                                                        'Hora' => trim(($candidate->hora_inicio ?: '').($candidate->hora_fin ? ' a '.$candidate->hora_fin : '')),
                                                        'Dirige' => $candidate->dirige_texto,
                                                        'Participantes' => $candidate->participantes_texto,
                                                        'Indicador' => $candidate->indicador,
                                                        'Recursos' => $candidate->recursos,
                                                        'Observaciones' => $candidate->observaciones,
                                                        'Responsable' => $candidate->responsable,
                                                        'Departamento' => $candidate->departamento,
                                                    ] as $etiqueta => $valor)
                                                        @if(filled($valor))
                                                            <div>
                                                                <span class="block font-semibold text-gray-500 dark:text-gray-400">{{ $etiqueta }}</span>
                                                                <span class="whitespace-pre-wrap">{{ $valor }}</span>
                                                            </div>
                                                        @endif
                                                    @endforeach

                                                    @if(filled($candidate->texto_fuente))
                                                        <div class="md:col-span-2 xl:col-span-3">
                                                            <span class="block font-semibold text-gray-500 dark:text-gray-400">Texto fuente</span>
                                                            <span class="whitespace-pre-wrap">{{ $candidate->texto_fuente }}</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            </details>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        {{-- Previsualización del documento --}}
        <div class="rounded-lg bg-white shadow dark:bg-gray-800">
            <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <h3 class="text-lg font-semibold">Previsualización del documento</h3>
                <span class="text-sm text-gray-500 dark:text-gray-400">
                    @if($preview['recortado'])
                        Mostrando las primeras {{ count($preview['lineas']) }} de {{ $preview['total_lineas'] }} líneas.
                    @else
                        {{ $preview['total_lineas'] }} líneas.
                    @endif
                </span>
            </div>

            @if(! $preview['disponible'])
                <div class="space-y-2 px-4 py-6">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $preview['mensaje'] }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Para volver a ver el documento completo, cárgalo de nuevo sin marcar «Eliminar el archivo original
                        al terminar». Las filas que ya se analizaron siguen disponibles en el buscador de arriba.
                    </p>
                </div>
            @elseif($preview['lineas'] === [])
                <p class="px-4 py-6 text-sm text-gray-500 dark:text-gray-400">
                    El documento no tiene texto extraíble.
                </p>
            @else
                <pre class="max-h-[32rem] overflow-auto whitespace-pre-wrap break-words px-4 py-3 text-xs leading-relaxed text-gray-800 dark:text-gray-100">{!! implode("\n", $this->getPreviewLinesHtml()) !!}</pre>
            @endif
        </div>
    </div>
</x-filament-panels::page>