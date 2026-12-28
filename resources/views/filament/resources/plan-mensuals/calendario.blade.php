<x-filament-panels::page>
    @php
        $plan = $this->getRecord();
        $semanas = $this->semanas();
        $diaSeleccionado = $this->diaSeleccionado();
        $tareas = $plan instanceof \App\Models\PlanMes ? $plan->tareasPrincipales() : [];
        $totales = $plan instanceof \App\Models\PlanMes
            ? $plan->totalesCumplimiento()
            : [
                'planificadas' => 0,
                'cumplidas' => 0,
                'pendientes' => 0,
                'nuevas' => 0,
                'porcentaje' => 0.0,
            ];

        $totalActividades = $totales['planificadas'] + $totales['nuevas'];
        $porcentaje = max(0, min(100, (float) $totales['porcentaje']));
        $hoy = \Carbon\CarbonImmutable::now();
        $anioPlan = $plan instanceof \App\Models\PlanMes
            ? (int) ($plan->planTrabajo?->anio ?? $hoy->year)
            : $hoy->year;
        $mesPlan = $plan instanceof \App\Models\PlanMes
            ? (int) ($plan->mes ?: $hoy->month)
            : $hoy->month;
        $esMesActual = $hoy->year === $anioPlan && $hoy->month === $mesPlan;
        $diasSemana = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
    @endphp

    @if ($plan instanceof \App\Models\PlanMes)
        <div class="cal-mes-resumen">
            <div class="cal-mes-resumen-titulo">
                <div>
                    <p class="cal-mes-resumen-eyebrow">{{ $plan->etiquetaTipo() }}</p>
                    <h2 class="cal-mes-resumen-mes">
                        {{ \App\Models\PlanMes::nombreMes($plan->mes) }} de {{ $anioPlan }}
                    </h2>
                </div>
                <span class="cal-mes-resumen-responsable">
                    {{ $plan->planTrabajo?->usuario?->name ?? 'Sin responsable' }}
                </span>
            </div>

            <div class="cal-metricas">
                <div class="cal-metrica">
                    <span class="cal-metrica-label">Actividades</span>
                    <strong class="cal-metrica-valor">{{ $totalActividades }}</strong>
                </div>
                <div class="cal-metrica">
                    <span class="cal-metrica-label">Cumplidas</span>
                    <strong class="cal-metrica-valor cal-metrica-valor-verde">{{ $totales['cumplidas'] }}</strong>
                </div>
                <div class="cal-metrica">
                    <span class="cal-metrica-label">Pendientes</span>
                    <strong class="cal-metrica-valor cal-metrica-valor-ambar">{{ $totales['pendientes'] }}</strong>
                </div>
            </div>

            <div class="cal-progreso">
                <div class="cal-progreso-top">
                    <span>Cumplimiento del mes</span>
                    <strong>{{ number_format($porcentaje, 0, ',', '.') }}%</strong>
                </div>
                <div class="cal-progreso-barra">
                    <span style="width: {{ $porcentaje }}%"></span>
                </div>
            </div>
        </div>
    @endif

    @if (count($tareas) > 0)
        <details class="cal-tareas">
            <summary>
                <span class="cal-tareas-titulo">Tareas principales del mes</span>
                <span class="cal-tareas-contador">{{ count($tareas) }}</span>
            </summary>
            <ol class="cal-tareas-lista">
                @foreach ($tareas as $tarea)
                    <li>
                        {{ $tarea['descripcion'] }}
                        @if ($tarea['lineamiento'] !== null)
                            <span class="cal-tareas-lineamiento">(Lineamiento: {{ $tarea['lineamiento'] }})</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </details>
    @endif

    <div class="cal-mes-layout">
        <section class="cal-mes-card">
            <header class="cal-mes-header">
                <div>
                    <h2 class="cal-mes-titulo">
                        @if ($plan instanceof \App\Models\PlanMes)
                            {{ \App\Models\PlanMes::nombreMes($plan->mes) }} {{ $anioPlan }}
                        @else
                            Calendario del plan
                        @endif
                    </h2>
                    <p class="cal-mes-ayuda">Selecciona un día para ver el detalle de sus actividades.</p>
                </div>

                @if ($esMesActual)
                    <button
                        type="button"
                        class="cal-boton-hoy"
                        wire:click="seleccionarDiaHoy"
                    >
                        Ir a hoy
                    </button>
                @endif
            </header>

            <div class="cal-mes-weekdays">
                @foreach ($diasSemana as $nombreDia)
                    <span>{{ $nombreDia }}</span>
                @endforeach
            </div>

            <div class="cal-mes-grid">
                @foreach ($semanas as $semana)
                    @foreach ($semana as $dia)
                        <button
                            type="button"
                            @class([
                                'cal-mes-dia',
                                'cal-dia-otro-mes' => ! $dia['del_mes'],
                                'cal-dia-hoy' => $dia['es_hoy'],
                                'cal-dia-seleccionado' => $diaSeleccionado && $diaSeleccionado['fecha'] === $dia['fecha'],
                            ])
                            wire:click="seleccionarDia('{{ $dia['fecha'] }}')"
                            aria-label="{{ $dia['nombre'] }} {{ $dia['numero'] }}, {{ count($dia['entradas']) }} actividades"
                        >
                            <span class="cal-mes-dia-top">
                                <span @class([
                                    'cal-mes-dia-numero',
                                    'cal-mes-dia-numero-hoy' => $dia['es_hoy'],
                                ])>
                                    {{ $dia['numero'] }}
                                </span>

                                @if (count($dia['entradas']) > 0)
                                    <span class="cal-mes-dia-conteo">{{ count($dia['entradas']) }}</span>
                                @endif
                            </span>

                            <span class="cal-mes-dia-eventos">
                                @foreach (array_slice($dia['entradas'], 0, 2) as $entrada)
                                    <span @class([
                                        'cal-mini-evento',
                                        'cal-mini-evento-cumplida' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_CUMPLIDA,
                                        'cal-mini-evento-incumplida' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_INCUMPLIDA,
                                        'cal-mini-evento-suspendida' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_SUSPENDIDA,
                                        'cal-mini-evento-pendiente' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_PENDIENTE,
                                        'cal-mini-evento-pospuesta' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_POSPUESTA,
                                    ])>
                                        <span class="cal-mini-hora">
                                            @if ($entrada['hora'])
                                                {{ $entrada['hora'] }}
                                            @else
                                                Día completo
                                            @endif
                                        </span>
                                        <span class="cal-mini-texto">{{ $entrada['descripcion'] }}</span>
                                    </span>
                                @endforeach

                                @if (count($dia['entradas']) > 2)
                                    <span class="cal-mas">+{{ count($dia['entradas']) - 2 }} más</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                @endforeach
            </div>

            <footer class="cal-leyenda">
                <span class="cal-leyenda-item">
                    <span class="cal-leyenda-dot cal-dot-pendiente"></span>
                    Pendiente
                </span>
                <span class="cal-leyenda-item">
                    <span class="cal-leyenda-dot cal-dot-cumplida"></span>
                    Cumplida
                </span>
                <span class="cal-leyenda-item">
                    <span class="cal-leyenda-dot cal-dot-incumplida"></span>
                    Incumplida
                </span>
                <span class="cal-leyenda-item">
                    <span class="cal-leyenda-dot cal-dot-suspendida"></span>
                    Suspendida
                </span>
                <span class="cal-leyenda-item">
                    <span class="cal-leyenda-dot cal-dot-pospuesta"></span>
                    Pospuesta
                </span>
            </footer>
        </section>

        <aside class="cal-agenda-card">
            @if ($diaSeleccionado)
                <header class="cal-agenda-header">
                    <p class="cal-agenda-eyebrow">Día seleccionado</p>
                    <h2 class="cal-agenda-fecha">
                        {{ $diaSeleccionado['nombre'] }}, {{ $diaSeleccionado['numero'] }}
                    </h2>
                    <span class="cal-agenda-conteo">
                        {{ count($diaSeleccionado['entradas']) }}
                        {{ count($diaSeleccionado['entradas']) === 1 ? 'actividad' : 'actividades' }}
                    </span>
                </header>

                <div class="cal-agenda-lista">
                    @forelse ($diaSeleccionado['entradas'] as $entrada)
                        <article @class([
                            'cal-agenda-item',
                            'cal-agenda-item-cumplida' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_CUMPLIDA,
                            'cal-agenda-item-incumplida' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_INCUMPLIDA,
                            'cal-agenda-item-suspendida' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_SUSPENDIDA,
                            'cal-agenda-item-pendiente' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_PENDIENTE,
                            'cal-agenda-item-pospuesta' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_POSPUESTA,
                        ])>
                            <div class="cal-agenda-top">
                                <span class="cal-agenda-hora">
                                    @if ($entrada['hora'])
                                        {{ $entrada['hora'] }}@if ($entrada['hora_fin'])<span class="cal-agenda-hora-fin">–{{ $entrada['hora_fin'] }}</span>@endif
                                    @else
                                        Todo el día
                                    @endif
                                </span>

                                <div class="cal-agenda-badges">
                                    @if ($entrada['numero'])
                                        <span class="cal-agenda-numero">#{{ $entrada['numero'] }}</span>
                                    @endif
                                    @if ($entrada['es_nueva'])
                                        <x-filament::badge color="info" size="xs">Nueva</x-filament::badge>
                                    @endif
                                </div>
                            </div>

                            <h3 class="cal-agenda-titulo">{{ $entrada['descripcion'] }}</h3>

                            <p @class([
                                'cal-agenda-estado',
                                'cal-agenda-estado-cumplida' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_CUMPLIDA,
                                'cal-agenda-estado-incumplida' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_INCUMPLIDA,
                                'cal-agenda-estado-pendiente' => $entrada['estado_key'] === \App\Models\PlanItem::ESTADO_PENDIENTE,
                            ])>
                                {{ $entrada['estado'] }}
                            </p>

                            @if ($entrada['lugar'] || $entrada['dirige'] || $entrada['participantes'])
                                <dl class="cal-agenda-meta">
                                    @if ($entrada['lugar'])
                                        <div>
                                            <dt>Lugar</dt>
                                            <dd>{{ $entrada['lugar'] }}</dd>
                                        </div>
                                    @endif
                                    @if ($entrada['dirige'])
                                        <div>
                                            <dt>Dirige</dt>
                                            <dd>{{ $entrada['dirige'] }}</dd>
                                        </div>
                                    @endif
                                    @if ($entrada['participantes'])
                                        <div>
                                            <dt>Participan</dt>
                                            <dd>{{ $entrada['participantes'] }}</dd>
                                        </div>
                                    @endif
                                </dl>
                            @endif
                        </article>
                    @empty
                        <div class="cal-agenda-vacio">
                            <span class="cal-agenda-vacio-icono">✓</span>
                            <p>No hay actividades para este día.</p>
                        </div>
                    @endforelse
                </div>
            @else
                <div class="cal-agenda-vacio">
                    <p>Selecciona un día del calendario.</p>
                </div>
            @endif
        </aside>
    </div>
</x-filament-panels::page>