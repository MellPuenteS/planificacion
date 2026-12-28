<x-filament-panels::page>
    @php
        $inicio = $this->semanaInicio();
        $fin = $inicio->addDays(6);
        $responsables = $this->responsables();
        $dias = $this->dias();
    @endphp

    <div class="cal-toolbar">
        <div class="cal-nav">
            <x-filament::button
                color="gray"
                icon="heroicon-o-chevron-left"
                wire:click="semanaAnterior"
            >
                Anterior
            </x-filament::button>

            <x-filament::button color="primary" wire:click="semanaActual">
                Hoy
            </x-filament::button>

            <x-filament::button
                color="gray"
                icon="heroicon-o-chevron-right"
                icon-position="after"
                wire:click="semanaSiguiente"
            >
                Siguiente
            </x-filament::button>

            <span class="cal-rango">
                {{ $inicio->format('d/m/Y') }} — {{ $fin->format('d/m/Y') }}
            </span>
        </div>

        @if (count($responsables) > 1)
            <div class="cal-filtro">
                <label for="cal-responsable">Responsable</label>
                <select id="cal-responsable" wire:model.live="responsableId">
                    <option value="">Todos</option>
                    @foreach ($responsables as $id => $nombre)
                        <option value="{{ $id }}">{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    <div class="cal-semana">
        @foreach ($dias as $dia)
            <section @class(['cal-dia', 'cal-hoy' => $dia['es_hoy']])>
                <header>
                    <span class="cal-dia-nombre">{{ $dia['nombre'] }}</span>
                    <span class="cal-dia-numero">{{ $dia['numero'] }}</span>
                </header>

                <div class="cal-entradas">
                    @forelse ($dia['entradas'] as $entrada)
                        <article @class([
                            'cal-entrada',
                            'cal-actividad' => $entrada['tipo'] === 'actividad',
                            'cal-plan' => $entrada['tipo'] === 'plan',
                        ])>
                            <div class="cal-hora">
                                @if ($entrada['hora'])
                                    {{ $entrada['hora'] }}@if ($entrada['hora_fin'])<span class="cal-hora-fin">–{{ $entrada['hora_fin'] }}</span>@endif
                                @else
                                    Todo el día
                                @endif
                            </div>

                            <div class="cal-titulo">
                                @if ($entrada['url'])
                                    <a href="{{ $entrada['url'] }}">{{ $entrada['titulo'] }}</a>
                                @else
                                    {{ $entrada['titulo'] }}
                                @endif
                            </div>

                            <div class="cal-meta">
                                <span class="cal-etiqueta">{{ $entrada['plan'] }}</span>
                                @if ($entrada['lugar'])
                                    <span>· {{ $entrada['lugar'] }}</span>
                                @endif
                                @if ($entrada['responsable'])
                                    <span>· {{ $entrada['responsable'] }}</span>
                                @endif
                                @if ($entrada['estado'])
                                    <span class="cal-estado">· {{ ucfirst($entrada['estado']) }}</span>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="cal-vacio">Sin actividades</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
