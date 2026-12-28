<x-filament-panels::page>
    <div>
        <x-filament::link
            :href="\App\Filament\Resources\PlanIndividuals\PlanIndividualResource::getUrl('especialistas', ['area' => request()->query('area')])"
            icon="heroicon-m-arrow-left"
            color="gray"
        >
            Volver a especialistas
        </x-filament::link>
    </div>

    @php
        $anios = $this->getAnios();
        $totales = $this->getTotales();
        $partes = preg_split('/\s+/', trim((string) $this->especialista->name)) ?: [];
        $iniciales = strtoupper(
            mb_substr($partes[0] ?? '', 0, 1).mb_substr($partes[1] ?? '', 0, 1),
        );
    @endphp

    {{-- Encabezado del especialista --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary-700 via-primary-600 to-primary-500 p-6 text-white shadow-lg sm:p-8">
        <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>

        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-white/15 text-lg font-bold text-white ring-2 ring-white/30 backdrop-blur">
                    {{ $iniciales }}
                </span>

                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-white/70">
                        Especialista
                    </p>
                    <h2 class="mt-1 truncate text-2xl font-bold tracking-tight sm:text-3xl">
                        {{ $this->especialista->name }}
                    </h2>
                    <p class="mt-1 flex items-center gap-1.5 text-sm text-white/80">
                        <x-filament::icon icon="heroicon-m-building-office-2" class="h-4 w-4 shrink-0" />
                        {{ $this->especialista->area?->name ?? 'Sin área' }}
                    </p>
                </div>
            </div>

            <dl class="grid shrink-0 grid-cols-3 divide-x divide-white/15 rounded-xl bg-white/10 text-center backdrop-blur-sm">
                <div class="px-4 py-3 sm:px-6">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Años</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $totales['anios'] }}</dd>
                </div>
                <div class="px-4 py-3 sm:px-6">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Planes</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $totales['planes'] }}</dd>
                </div>
                <div class="px-4 py-3 sm:px-6">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Meses</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $totales['meses'] }}</dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- Años con planes --}}
    <div class="mt-6 space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-base font-semibold text-gray-950 dark:text-white">Años con planes</h3>
            <x-filament::badge color="gray">{{ count($anios) }}</x-filament::badge>
            <span class="text-xs text-gray-500 dark:text-gray-400">
                Seleccione un año para ver sus meses
            </span>
        </div>

        @if (empty($anios))
            <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-white/60 px-6 py-14 text-center dark:border-white/10 dark:bg-white/5">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                    <x-filament::icon icon="heroicon-o-calendar" class="h-7 w-7" />
                </span>
                <h3 class="mt-4 text-base font-semibold text-gray-950 dark:text-white">
                    Aún no hay planes individuales
                </h3>
                <p class="mt-1 max-w-md text-sm text-gray-500 dark:text-gray-400">
                    Cuando se cree el primer plan del mes para este especialista aparecerá aquí,
                    agrupado por año.
                </p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                @foreach ($anios as $item)
                    @php
                        $esActual = $item['anio'] === (int) now()->year;
                        $porcentaje = min(100, (int) round(($item['meses'] / 12) * 100));
                    @endphp

                    <a
                        href="{{ \App\Filament\Resources\PlanIndividuals\PlanIndividualResource::getUrl('especialista-anio', ['usuario' => $this->especialista->getKey(), 'anio' => $item['anio']]) }}"
                        class="group relative flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition duration-150 hover:-translate-y-0.5 hover:border-primary-400 hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-white/10 dark:bg-gray-900 dark:hover:border-primary-500/60 {{ $esActual ? 'ring-2 ring-primary-500/50' : '' }}"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-3xl font-bold tracking-tight text-gray-950 dark:text-white">
                                    {{ $item['anio'] }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $item['planes'] }} {{ $item['planes'] === 1 ? 'plan' : 'planes' }}
                                    · {{ $item['meses'] }} de 12 meses
                                </p>
                            </div>

                            @if ($esActual)
                                <x-filament::badge color="success">Año actual</x-filament::badge>
                            @else
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-50 text-gray-400 dark:bg-white/5 dark:text-gray-500">
                                    <x-filament::icon icon="heroicon-m-calendar" class="h-4 w-4" />
                                </span>
                            @endif
                        </div>

                        @if ($item['meses'] === 12)
                            <x-filament::badge color="success">Año completo</x-filament::badge>
                        @endif

                        <div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <div
                                    class="h-1.5 rounded-full bg-gradient-to-r from-primary-700 to-primary-500"
                                    style="width: {{ $porcentaje }}%"
                                ></div>
                            </div>
                            <p class="mt-1.5 text-[11px] text-gray-400 dark:text-gray-500">
                                {{ $porcentaje }}% de los meses con plan
                            </p>
                        </div>

                        <div class="mt-auto flex items-center justify-between border-t border-gray-100 pt-3 text-xs font-medium text-primary-600 dark:border-white/10 dark:text-primary-400">
                            <span>Ver meses</span>
                            <x-filament::icon
                                icon="heroicon-m-arrow-right"
                                class="h-4 w-4 transition group-hover:translate-x-0.5"
                            />
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
