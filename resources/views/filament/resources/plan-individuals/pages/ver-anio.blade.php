<x-filament-panels::page>
    <div>
        <x-filament::link
            :href="\App\Filament\Resources\PlanIndividuals\PlanIndividualResource::getUrl('especialista', ['usuario' => $this->especialista->getKey()])"
            icon="heroicon-m-arrow-left"
            color="gray"
        >
            Volver a los años de {{ $this->especialista->name }}
        </x-filament::link>
    </div>

    @php
        $planes = $this->getPlanes();
        $resumen = $this->getResumen();
        $partes = preg_split('/\s+/', trim((string) $this->especialista->name)) ?: [];
        $iniciales = strtoupper(
            mb_substr($partes[0] ?? '', 0, 1).mb_substr($partes[1] ?? '', 0, 1),
        );
    @endphp

    {{-- Encabezado del año --}}
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary-700 via-primary-600 to-primary-500 p-6 text-white shadow-lg sm:p-8">
        <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/4 h-56 w-56 rounded-full bg-white/5 blur-2xl"></div>

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-white/15 text-lg font-bold text-white ring-2 ring-white/30 backdrop-blur">
                    {{ $iniciales }}
                </span>

                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-white/70">
                        Planes individuales
                    </p>
                    <h2 class="mt-1 truncate text-2xl font-bold tracking-tight sm:text-3xl">
                        {{ $this->especialista->name }}
                        <span class="text-white/70">· {{ $this->anio }}</span>
                    </h2>
                    <p class="mt-1 flex items-center gap-1.5 text-sm text-white/80">
                        <x-filament::icon icon="heroicon-m-building-office-2" class="h-4 w-4 shrink-0" />
                        {{ $this->especialista->area?->name ?? 'Sin área' }}
                    </p>
                </div>
            </div>

            <dl class="grid shrink-0 grid-cols-2 gap-px overflow-hidden rounded-xl bg-white/15 text-center backdrop-blur-sm sm:grid-cols-4 lg:gap-px">
                <div class="bg-primary-600/40 px-4 py-3">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Planes</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $resumen['planes'] }}</dd>
                </div>
                <div class="bg-primary-600/40 px-4 py-3">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Actividades</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $resumen['actividades'] }}</dd>
                </div>
                <div class="bg-primary-600/40 px-4 py-3">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Tareas</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $resumen['tareas'] }}</dd>
                </div>
                <div class="bg-primary-600/40 px-4 py-3">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-white/70">Reportados</dt>
                    <dd class="mt-1 text-2xl font-bold">{{ $resumen['reportados'] }}</dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- Planes por mes --}}
    <div class="mt-6 space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-base font-semibold text-gray-950 dark:text-white">Planes del año</h3>
            <x-filament::badge color="gray">{{ $resumen['planes'] }}</x-filament::badge>
            <span class="text-xs text-gray-500 dark:text-gray-400">
                Un plan individual por cada mes registrado
            </span>
        </div>

        @if ($planes->isEmpty())
            <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 bg-white/60 px-6 py-14 text-center dark:border-white/10 dark:bg-white/5">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                    <x-filament::icon icon="heroicon-o-document-text" class="h-7 w-7" />
                </span>
                <h3 class="mt-4 text-base font-semibold text-gray-950 dark:text-white">
                    Sin planes en {{ $this->anio }}
                </h3>
                <p class="mt-1 max-w-md text-sm text-gray-500 dark:text-gray-400">
                    Cree el primer plan individual de este especialista en {{ $this->anio }}.
                    Seleccione el mes al completar el formulario.
                </p>

                @if (\App\Filament\Resources\PlanIndividuals\PlanIndividualResource::canCreatePlanFor($this->especialista))
                    <x-filament::button
                        class="mt-5"
                        icon="heroicon-m-plus"
                        wire:click="mountAction('crearPlan')"
                    >
                        Crear plan individual
                    </x-filament::button>
                @endif
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                @foreach ($planes as $plan)
                    @php
                        $nombreMes = \App\Models\PlanMes::nombreMes($plan->mes);
                        $abreviatura = \Illuminate\Support\Str::upper(mb_substr($nombreMes, 0, 3));
                        $esMesActual = $plan->mes === (int) now()->month
                            && $plan->anioReportado() === (int) now()->year;

                        $colorEstado = match ($plan->estado) {
                            \App\Models\PlanMes::ESTADO_ENVIADO => 'warning',
                            \App\Models\PlanMes::ESTADO_APROBADO => 'success',
                            default => 'gray',
                        };
                    @endphp

                    <div class="group relative flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition duration-150 hover:border-primary-300 hover:shadow-md dark:border-white/10 dark:bg-gray-900 dark:hover:border-primary-500/60 {{ $esMesActual ? 'ring-2 ring-primary-500/50' : '' }}">
                        <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-primary-700 to-primary-500"></span>

                        <div class="flex items-start gap-3 p-5">
                            <span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-lg bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-300">
                                <span class="text-[10px] font-bold uppercase tracking-wide">{{ $abreviatura }}</span>
                                <span class="text-sm font-bold">{{ $plan->mes }}</span>
                            </span>

                            <div class="min-w-0 flex-1">
                                <h4 class="truncate text-sm font-semibold text-gray-950 dark:text-white">
                                    {{ $nombreMes }} {{ $plan->anioReportado() }}
                                </h4>
                                <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $plan->entidad ?? ($plan->planTrabajo?->area?->name ?? 'Plan individual') }}
                                </p>
                                @if ($plan->updated_at)
                                    <p class="mt-1 text-[11px] text-gray-400 dark:text-gray-500">
                                        Actualizado {{ $plan->updated_at->diffForHumans() }}
                                    </p>
                                @endif
                            </div>

                            <x-filament::badge :color="$colorEstado">
                                {{ ucfirst($plan->estado) }}
                            </x-filament::badge>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 px-5">
                            <x-filament::badge color="gray">
                                {{ $plan->items_count }} {{ $plan->items_count === 1 ? 'actividad' : 'actividades' }}
                            </x-filament::badge>

                            <x-filament::badge color="gray">
                                {{ count($plan->tareasPrincipales()) }} tareas principales
                            </x-filament::badge>

                            @if ($plan->reportado_en)
                                <x-filament::badge color="success">Reportado</x-filament::badge>
                            @endif
                        </div>

                        <div class="mt-4 flex justify-end border-t border-gray-100 px-4 py-3 dark:border-white/10">
                            <x-filament::button
                                tag="a"
                                :href="\App\Filament\Resources\PlanIndividuals\PlanIndividualResource::getUrl('view', ['record' => $plan])"
                                size="sm"
                                icon="heroicon-m-eye"
                            >
                                Ver plan
                            </x-filament::button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
