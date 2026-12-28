<x-filament-panels::page>
    <style>
        .graficas-contenedor {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 2.5rem;
        }
        .grafica-item {
            flex: 1 1 calc(50% - 0.5rem);
            min-width: 300px;
            max-width: calc(50% - 0.5rem);
        }
        @media (max-width: 768px) {
            .grafica-item {
                flex: 1 1 100%;
                max-width: 100%;
            }
        }
        .grafica-item .fi-wi-chart {
            width: 100% !important;
        }
        .grafica-item .fi-wi-chart .fi-wi-chart-canvas-ctn {
            height: 220px !important;
            max-height: 220px !important;
        }
    </style>

{{-- CONTENEDOR 1: SUBIDA DE ARCHIVO (más estrecho y centrado) --}}
<div class="w-full max-w-md mx-auto">
    <x-filament::section collapsible>
        <x-slot name="heading">
            <div class="flex items-center gap-3">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-50 dark:bg-primary-900/20">
                    <x-heroicon-o-cloud-arrow-up class="size-5 text-primary-600 dark:text-primary-400" />
                </div>
                <div>
                    <span class="text-base font-semibold text-gray-900 dark:text-white">
                        Subir archivo Word
                    </span>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Convierta el documento oficial a <strong>.docx</strong> antes de subirlo.
                    </p>
                </div>
            </div>
        </x-slot>

        <form wire:submit="previsualizar" class="space-y-4">
            {{ $this->form }}
            <div class="flex items-center justify-end pt-4 border-t border-gray-100 dark:border-gray-800">
                <x-filament::button type="submit" icon="heroicon-o-eye" size="md">
                    Previsualizar importación
                </x-filament::button>
            </div>
        </form>
    </x-filament::section>
</div>

    {{-- CONTENEDOR 2: PREVISUALIZACIÓN + KPIs + GRÁFICAS (ancho completo) --}}
    <div class="w-full max-w-7xl mx-auto mt-8 space-y-6">

        {{-- PREVISUALIZACIÓN --}}
        @if($mostrarPreview && count($importacion) > 0)
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center justify-between w-full">
                        <div class="flex items-center gap-3">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-50 dark:bg-primary-900/20">
                                <x-heroicon-o-table-cells class="size-5 text-primary-600 dark:text-primary-400" />
                            </div>
                            <div>
                                <span class="text-base font-semibold text-gray-900 dark:text-white">Previsualización</span>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Revise los datos antes de confirmar la importación.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-filament::badge color="success" icon="heroicon-o-check-circle" size="sm">
                                {{ collect($importacion)->where('estado', 'ok')->count() }} OK
                            </x-filament::badge>
                            @php $errores = collect($importacion)->where('estado', 'error')->count(); @endphp
                            @if($errores > 0)
                                <x-filament::badge color="danger" icon="heroicon-o-exclamation-triangle" size="sm">
                                    {{ $errores }} errores
                                </x-filament::badge>
                            @endif
                        </div>
                    </div>
                </x-slot>

                <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                    <div class="overflow-x-auto max-h-80 overflow-y-auto">
                        <table class="w-full text-sm">
                            <thead class="sticky top-0 bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">#</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Fecha</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">No.</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Tema</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Ponente (doc)</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Ponente (normalizado)</th>
                                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($importacion as $item)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30">
                                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ $loop->iteration }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap text-gray-700 dark:text-gray-300">{{ $item['fecha'] ?? '—' }}</td>
                                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ $item['no_punto'] ?? '—' }}</td>
                                        <td class="px-4 py-3 text-gray-900 dark:text-white max-w-md">
                                            <span class="line-clamp-2" title="{{ $item['tema'] }}">{{ $item['tema'] }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 italic">{{ $item['ponente_doc'] ?? '—' }}</td>
                                        <td class="px-4 py-3">
                                            @if(!empty($item['ponente_normalizado']))
                                                <span class="inline-flex items-center gap-1.5 text-gray-900 dark:text-white">
                                                    <x-heroicon-s-check-circle class="size-4 text-success-500" />
                                                    {{ $item['ponente_normalizado'] }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 text-danger-600 dark:text-danger-400">
                                                    <x-heroicon-s-exclamation-triangle class="size-4" />
                                                    Sin mapear
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <x-filament::badge :color="$item['estado'] === 'ok' ? 'success' : 'danger'" size="sm">
                                                {{ $item['estado'] }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-6 border-t border-gray-100 dark:border-gray-800">
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-information-circle class="inline size-4 me-1" />
                        Los datos se guardarán en la base de datos al confirmar.
                    </p>
                    <div class="flex items-center gap-3">
                        <x-filament::button wire:click="cancelar" color="gray" size="md">Cancelar</x-filament::button>
                        <x-filament::button wire:click="confirmar" color="success" icon="heroicon-o-check-badge" size="md">Confirmar e importar</x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @endif

        {{-- KPIs --}}
        <div class="mt-10">
            @livewire(\App\Filament\Widgets\ConsejoStatsOverview::class)
        </div>

        {{-- GRÁFICAS --}}
        <div class="graficas-contenedor">
            <div class="grafica-item">
                @livewire(\App\Filament\Widgets\AcuerdosChart::class)
            </div>
            <div class="grafica-item">
                @livewire(\App\Filament\Widgets\ConsejosChart::class)
            </div>
        </div>

    </div>
</x-filament-panels::page>