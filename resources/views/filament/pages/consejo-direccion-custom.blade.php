<x-filament-panels::page>
    @if(! $record)
        <x-filament::section>
            <div class="text-center py-12">
                <x-heroicon-o-calendar class="w-16 h-16 mx-auto text-gray-400 mb-4" />
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No hay consejos registrados</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">Cree un consejo de dirección o importe el plan temático desde Word.</p>
                <x-filament::button :href="route('filament.admin.pages.importar-plan-tematico')" icon="heroicon-o-document-arrow-up">
                    Importar Plan Temático
                </x-filament::button>
            </div>
        </x-filament::section>
    @else
        <div class="space-y-6">
            {{-- HERO --}}
            <div class="custom-hero">
                <div>
                    <p class="custom-hero-eyebrow">Consejo de Dirección</p>
                    <h2>
                        {{ \Carbon\Carbon::parse($record->fecha_hora)->translatedFormat('l d \d\e F \d\e Y · H:i') }}
                    </h2>
                    <p>
                        {{ $record->lugar }} · Tipo: {{ ucfirst($record->tipo) }} · Estado: {{ ucfirst($record->estado) }}
                    </p>
                </div>
                <div class="custom-hero-stats">
                    <div>
                        <strong>{{ $record->planTemas->count() }}</strong>
                        <span>Temas</span>
                    </div>
                    <div>
                        <strong>{{ $record->acuerdos ? $record->acuerdos->count() : 0 }}</strong>
                        <span>Acuerdos</span>
                    </div>
                </div>
            </div>

            {{-- PLAN DE TEMAS --}}
            <x-filament::section>
                <x-slot name="heading">Plan de Temas / Orden del día</x-slot>
                <x-slot name="description">Temas aprobados para esta sesión</x-slot>
                <x-slot name="headerEnd">
                    <x-filament::badge color="{{ $record->estado === 'programado' ? 'success' : 'gray' }}" icon="heroicon-m-check-circle">
                        {{ ucfirst($record->estado) }}
                    </x-filament::badge>
                </x-slot>

                <div class="divide-y divide-gray-100 dark:divide-white/10">
                    @forelse ($record->planTemas as $index => $tema)
                        <div class="flex gap-4 py-4 items-start">
                            <div class="w-8 h-8 bg-gray-100 dark:bg-white/10 rounded-lg flex items-center justify-center text-xs font-semibold text-gray-600 dark:text-gray-300 shrink-0">
                                {{ $index + 1 }}
                            </div>
                            <div class="flex-1">
                                <h4 class="text-sm font-medium text-gray-900 dark:text-white">{{ $tema->titulo }}</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    {{ $tema->area ? $tema->area->name : 'Sin área' }} · Orden: {{ $tema->orden }}
                                    @if($tema->cargo) · Ponente: {{ $tema->cargo->name }} @endif
                                </p>
                            </div>
                            <div class="text-xs text-gray-400 flex items-center gap-1 shrink-0">
                                <x-heroicon-o-clock class="w-4 h-4" /> 15 min
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-sm text-gray-500 italic">No hay temas registrados para este consejo.</p>
                    @endforelse
                </div>
            </x-filament::section>

            {{-- ACUERDOS --}}
            <x-filament::section>
                <x-slot name="heading">Acuerdos Derivados</x-slot>
                <x-slot name="description">Compromisos adquiridos en esta sesión</x-slot>

                <div class="divide-y divide-gray-100 dark:divide-white/10">
                    @if($record->acuerdos && $record->acuerdos->count() > 0)
                        @foreach ($record->acuerdos as $acuerdo)
                            <div class="flex items-center gap-4 py-4">
                                <div class="w-12 h-12 bg-gray-100 dark:bg-white/10 rounded-lg flex flex-col items-center justify-center shrink-0">
                                    <strong class="text-sm font-bold text-gray-900 dark:text-white leading-none">
                                        {{ \Carbon\Carbon::parse($acuerdo->fecha_compromiso)->format('d') }}
                                    </strong>
                                    <span class="text-[10px] uppercase text-gray-500 dark:text-gray-400">
                                        {{ \Carbon\Carbon::parse($acuerdo->fecha_compromiso)->format('M') }}
                                    </span>
                                </div>
                                <div class="flex-1">
                                    <h4 class="text-sm font-medium text-gray-900 dark:text-white">{{ $acuerdo->descripcion }}</h4>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Responsable: {{ $acuerdo->responsable }}</p>
                                </div>
                                <x-filament::icon-button icon="heroicon-o-chevron-right" color="gray" />
                            </div>
                        @endforeach
                    @else
                        <p class="py-4 text-sm text-gray-500 italic">No hay acuerdos registrados aún.</p>
                    @endif
                </div>
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>