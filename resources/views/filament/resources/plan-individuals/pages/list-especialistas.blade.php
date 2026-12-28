<x-filament-panels::page>
    @php
        $especialistas = $this->getEspecialistas();
        $areas = $this->getAreas();
        $totales = $this->getTotales();
    @endphp

    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary-700 via-primary-600 to-primary-500 p-6 text-white shadow-lg sm:p-8">
        <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-white/70">
                    Planificación · Individual
                </p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                    Planes individuales por especialista
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-white/80">
                    Consulte los especialistas, filtre por área y abra sus planes organizados por año y mes.
                </p>
            </div>

            <dl class="grid shrink-0 grid-cols-3 divide-x divide-white/15 rounded-xl bg-white/10 text-center backdrop-blur-sm">
                <div class="px-4 py-3 sm:px-6">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Especialistas</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $totales['especialistas'] }}</dd>
                </div>
                <div class="px-4 py-3 sm:px-6">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Planes</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $totales['planes'] }}</dd>
                </div>
                <div class="px-4 py-3 sm:px-6">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Años</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $totales['anios'] }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <section x-data="{ q: '' }" class="mt-6 space-y-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                    Directorio de especialistas
                </h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Seleccione un área para reducir la lista o busque por nombre.
                </p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:w-[34rem]">
                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Área</span>
                    <select
                        wire:model.live="areaId"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/40 dark:border-white/10 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">Todas las áreas ({{ $areas->count() }})</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->getKey() }}">
                                {{ $area->name }} ({{ $area->especialistas_count }})
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1.5">
                    <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Buscar especialista</span>
                    <span class="relative">
                        <x-filament::icon
                            icon="heroicon-m-magnifying-glass"
                            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                        />
                        <input
                            type="search"
                            x-model="q"
                            placeholder="Escriba un nombre…"
                            class="block w-full rounded-lg border border-gray-300 bg-white py-2 pl-9 pr-3 text-sm text-gray-950 shadow-sm placeholder:text-gray-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/40 dark:border-white/10 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500"
                        />
                    </span>
                </label>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[42rem] divide-y divide-gray-200 text-left dark:divide-white/10">
                    <thead class="bg-gray-50 dark:bg-white/5">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                Especialista
                            </th>
                            <th scope="col" class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                Área
                            </th>
                            <th scope="col" class="px-5 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                Planes
                            </th>
                            <th scope="col" class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                Años
                            </th>
                            <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                Consulta
                            </th>
                        </tr>
                    </thead>
                    <tbody x-ref="especialistas" class="divide-y divide-gray-100 dark:divide-white/10">
                        @foreach ($especialistas as $item)
                            @php
                                $areaNombre = $item['usuario']->area?->name ?? 'Sin área';
                                $textoBusqueda = \Illuminate\Support\Str::lower(
                                    $item['usuario']->name.' '.$areaNombre,
                                );
                            @endphp
                            <tr
                                data-search="{{ $textoBusqueda }}"
                                x-show="q.trim() === '' || $el.dataset.search.includes(q.trim().toLowerCase())"
                                class="transition hover:bg-primary-50/50 dark:hover:bg-primary-500/5"
                            >
                                <th scope="row" class="px-5 py-4 text-sm font-medium text-gray-950 dark:text-white">
                                    <a
                                        href="{{ \App\Filament\Resources\PlanIndividuals\PlanIndividualResource::getUrl('especialista', ['usuario' => $item['usuario']->getKey(), 'area' => $this->areaId]) }}"
                                        class="rounded-sm hover:text-primary-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:text-primary-400"
                                    >
                                        {{ $item['usuario']->name }}
                                    </a>
                                </th>
                                <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-300">
                                    {{ $areaNombre }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <x-filament::badge color="gray">
                                        {{ $item['planes'] }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($item['anios'] !== [])
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($item['anios'] as $anio)
                                                <x-filament::badge color="primary">{{ $anio }}</x-filament::badge>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-sm text-gray-400 dark:text-gray-500">Sin planes</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a
                                        href="{{ \App\Filament\Resources\PlanIndividuals\PlanIndividualResource::getUrl('especialista', ['usuario' => $item['usuario']->getKey(), 'area' => $this->areaId]) }}"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold text-primary-700 hover:bg-primary-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-300 dark:hover:bg-primary-500/10"
                                    >
                                        Ver años
                                        <x-filament::icon icon="heroicon-m-arrow-right" class="h-4 w-4" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div
                x-cloak
                x-show="!Array.from($refs.especialistas.querySelectorAll('tr[data-search]')).some(row => q.trim() === '' || row.dataset.search.includes(q.trim().toLowerCase()))"
                class="border-t border-gray-100 px-5 py-10 text-center dark:border-white/10"
                role="status"
                aria-live="polite"
            >
                <x-filament::icon icon="heroicon-o-magnifying-glass" class="mx-auto h-8 w-8 text-gray-400" />
                <h4 class="mt-3 text-sm font-semibold text-gray-950 dark:text-white">
                    {{ $especialistas === [] ? 'No hay especialistas en esta selección' : 'No se encontraron especialistas' }}
                </h4>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $especialistas === [] ? 'Pruebe con otra área o vuelva a mostrar todas las áreas.' : 'Cambie el texto de búsqueda para ver resultados.' }}
                </p>
                <button
                    type="button"
                    x-on:click="q = ''"
                    x-show="q.trim() !== ''"
                    class="mt-3 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    Limpiar búsqueda
                </button>
            </div>
        </div>
    </section>
</x-filament-panels::page>
