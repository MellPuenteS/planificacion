<x-filament-panels::page>

    <style>
        .participantes-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        @media (min-width: 1024px) {
            .participantes-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        /* Ocultar visualmente en la cabecera los botones de acciones que se invocan desde el Blade */
        .fi-header-actions .fi-ac-action:has([data-action="agregar_invitados"]),
        .fi-header-actions .fi-ac-action:has([data-action="eliminar_invitado"]),
        .fi-header-actions .fi-ac-action:has([data-action="chequear_acuerdo"]),
        .fi-header-actions [data-action="agregar_invitados"],
        .fi-header-actions [data-action="eliminar_invitado"],
        .fi-header-actions [data-action="chequear_acuerdo"],
        .fi-header-actions .fi-ac-btn:has([wire\:click*="agregar_invitados"]),
        .fi-header-actions .fi-ac-btn:has([wire\:click*="eliminar_invitado"]),
        .fi-header-actions .fi-ac-btn:has([wire\:click*="chequear_acuerdo"]) {
            display: none !important;
        }
    </style>

    <div x-data="{ activeTab: 'temas' }">

        <!-- Hero -->
        <div class="custom-hero">
            <div>
                <p class="custom-hero-eyebrow">Consejo de Dirección</p>
                <h2>{{ \Carbon\Carbon::parse($record->fecha_hora)->locale('es')->translatedFormat('l d \d\e F \d\e Y · H:i') }}</h2>
                <p>{{ $record->lugar }} · Tipo: {{ ucfirst($record->tipo) }} · Estado: {{ ucfirst($record->estado) }}</p>
            </div>
            <div class="custom-hero-stats">
                <div>
                    <strong>{{ $record->planTemas->count() + \App\Models\PlantillaConsejoPunto::activos()->paraArea($record->area_id)->count() }}</strong>
                    <span>Temas</span>
                </div>
                <div>
                    <strong>{{ $record->acuerdos ? $record->acuerdos->count() : 0 }}</strong>
                    <span>Acuerdos</span>
                </div>
            </div>
        </div>

        <!-- Pestañas -->
        <div class="custom-tabs-nav">
            <button class="custom-tab-btn" :class="{ 'active': activeTab === 'temas' }" x-on:click="activeTab = 'temas'">
                <x-heroicon-o-list-bullet class="custom-tab-icon" />
                Plan de Temas
            </button>
            <button class="custom-tab-btn" :class="{ 'active': activeTab === 'acuerdos' }" x-on:click="activeTab = 'acuerdos'">
                <x-heroicon-o-clipboard-document-check class="custom-tab-icon" />
                Acuerdos
            </button>
            <button class="custom-tab-btn" :class="{ 'active': activeTab === 'participantes' }" x-on:click="activeTab = 'participantes'">
                <x-heroicon-o-users class="custom-tab-icon" />
                Participantes
            </button>
            <button class="custom-tab-btn" :class="{ 'active': activeTab === 'miembros' }" x-on:click="activeTab = 'miembros'">
                <x-heroicon-o-user-group class="custom-tab-icon" />
                Miembros
            </button>
            <button class="custom-tab-btn" :class="{ 'active': activeTab === 'invitados' }" x-on:click="activeTab = 'invitados'">
                <x-heroicon-o-user-plus class="custom-tab-icon" />
                Invitados
            </button>
        </div>

        <!-- PESTAÑA 1: PLAN DE TEMAS -->
        <div x-show="activeTab === 'temas'" x-transition.opacity>
            <div class="custom-panel">
                <div class="custom-panel-header">
                    <div>
                        <h3>Plan de Temas / Orden del día</h3>
                        <p>Temas aprobados para esta sesión</p>
                    </div>
                    <x-filament::badge color="{{ $record->estado === 'programado' ? 'success' : 'gray' }}" icon="heroicon-m-check-circle">
                        {{ ucfirst($record->estado) }}
                    </x-filament::badge>
                </div>
                <ul class="custom-list">
                    @php
                        $temasFijos = \App\Models\PlantillaConsejoPunto::activos()
                            ->paraArea($record->area_id)
                            ->get()
                            ->map(function($p) {
                                return (object)[
                                    'titulo' => $p->titulo,
                                    'area' => (object)['name' => 'Consejo'],
                                    'orden' => $p->orden,
                                    'es_fijo' => true,
                                    'cargo' => $p->ponente_cargo,
                                ];
                            });

                        $temasManuales = $record->planTemas->map(function($t) {
                            return (object)[
                                'titulo' => $t->titulo,
                                'area' => $t->area,
                                'orden' => $t->orden,
                                'es_fijo' => false,
                                'cargo' => null,
                            ];
                        });

                        $planCombinado = $temasFijos->concat($temasManuales)->sortBy('orden')->values();
                    @endphp

                    @forelse ($planCombinado as $index => $tema)
                        <li class="custom-list-item">
                            <div class="custom-number">{{ $index + 1 }}</div>
                            <div class="custom-content">
                                <h4>
                                    {{ $tema->titulo }}
                                    @if($tema->es_fijo)
                                        <span class="badge-fijo">Fijo</span>
                                    @endif
                                </h4>
                                <p>
                                    {{ $tema->area ? $tema->area->name : 'Sin área' }}
                                    @if($tema->cargo) · {{ $tema->cargo }} @endif
                                    · Orden: {{ $tema->orden }}
                                </p>
                            </div>
                            <div class="custom-time">
                                <x-heroicon-o-clock class="custom-time-icon" /> 15 min
                            </div>
                        </li>
                    @empty
                        <li class="custom-list-item">
                            <p class="custom-empty">No hay temas registrados para este consejo.</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <!-- PESTAÑA 2: ACUERDOS -->
        <div x-show="activeTab === 'acuerdos'" x-transition.opacity style="display: none;">

            <div class="custom-panel">
                <div class="custom-panel-header">
                    <div>
                        <h3>Acuerdos a chequear en esta sesión</h3>
                        <p>Vencidos, por vencer y pendientes de chequeo</p>
                    </div>
                </div>
                <ul class="custom-list">
                    @php
                        $acuerdosAChequear = $this->acuerdosParaChequear();
                    @endphp

                    @forelse($acuerdosAChequear as $acuerdo)
                        <li class="custom-list-item custom-list-item-center">
                            <div class="custom-number">{{ $acuerdo->numero }}</div>
                            <div class="custom-content">
                                <h4>{{ $acuerdo->descripcion }}</h4>
                                <p>
                                    Responsable: {{ $acuerdo->responsable?->name ?? 'N/A' }}
                                    · Vence: {{ $acuerdo->fecha_cumplimiento?->format('d/m/Y') }}
                                    · Estado: {{ $acuerdo->estado }}
                                </p>
                            </div>

                            <x-filament::button
                                color="success"
                                size="sm"
                                icon="heroicon-m-check-badge"
                                wire:click="mountAction('chequear_acuerdo', { acuerdo_id: {{ $acuerdo->id }} })"
                            >
                                Chequear
                            </x-filament::button>
                        </li>
                    @empty
                        <li class="custom-list-item">
                            <p class="custom-empty">No hay acuerdos pendientes de chequeo en esta sesión.</p>
                        </li>
                    @endforelse
                </ul>
            </div>

            <div class="custom-panel">
                <div class="custom-panel-header">
                    <div>
                        <h3>Acuerdos Permanentes</h3>
                        <p>Compromisos fijos de la plantilla</p>
                    </div>
                </div>
                <ul class="custom-list">
                    @php
                        $permanentes = \App\Models\PlantillaConsejoAcuerdo::activos()
                            ->paraArea($record->area_id)
                            ->get();
                    @endphp

                    @forelse($permanentes as $p)
                        <li class="custom-list-item">
                            <div class="custom-content">
                                <h4>{{ $p->descripcion }} <span class="badge-fijo">Permanente</span></h4>
                                <p>Responsable: {{ $p->responsable_cargo }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="custom-list-item">
                            <p class="custom-empty">No hay acuerdos permanentes definidos.</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <!-- PESTAÑA 3: PARTICIPANTES -->
        <div x-show="activeTab === 'participantes'" x-transition.opacity style="display: none;">

            @php
                $normalizer = new \App\Services\PlanTematico\PonenteNormalizer();

                $miembros = \App\Models\User::where('es_miembro_consejo', true)->orderBy('name')->get();
                $miembrosIds = $miembros->pluck('id')->map(fn ($id) => (int) $id)->all();

                $ponentesUsuarios = collect();
                $cargosDeTemas = $record->planTemas->pluck('cargo_id')->filter()->unique()->values();
                if ($cargosDeTemas->isNotEmpty()) {
                    foreach (\App\Models\User::whereIn('cargo_id', $cargosDeTemas)->get() as $u) {
                        $ponentesUsuarios->push($u);
                    }
                }

                $cargosMultiples = $record->planTemas
                    ->pluck('cargos_ids')
                    ->filter()
                    ->flatMap(fn ($ids) => is_array($ids) ? $ids : [])
                    ->unique()
                    ->values();

                if ($cargosMultiples->isNotEmpty()) {
                    foreach (\App\Models\User::whereIn('cargo_id', $cargosMultiples)->get() as $u) {
                        $ponentesUsuarios->push($u);
                    }
                }

                $ponentesUsuarios = $ponentesUsuarios->unique('id')->values();

                $ponentesCargosNominales = collect();
                $ponentesTexto = $record->planTemas->pluck('ponente_texto')->filter()->unique()->values();

                foreach ($ponentesTexto as $texto) {
                    [$cargoId, $nombreNorm] = $normalizer->resolver($texto);
                    $nombreVisible = $nombreNorm ?: ucwords(mb_strtolower($texto, 'UTF-8'));

                    if ($ponentesUsuarios->contains(fn ($u) => strcasecmp($u->name, $nombreVisible) === 0)) {
                        continue;
                    }
                    if ($ponentesCargosNominales->contains(fn ($c) => strcasecmp($c->name, $nombreVisible) === 0)) {
                        continue;
                    }

                    $cargoReal = $cargoId
                        ? \App\Models\Chumano\Cargo::find($cargoId)
                        : \App\Models\Chumano\Cargo::whereRaw('UPPER(name) = ?', [mb_strtoupper($nombreVisible, 'UTF-8')])->first();

                    $area = $cargoReal?->areas?->first();

                    $ponentesCargosNominales->push((object)[
                        'id' => 'texto-' . md5($texto),
                        'name' => $nombreVisible,
                        'cargo' => (object)['name' => $nombreVisible],
                        'area' => $area ? (object)['name' => $area->name] : null,
                    ]);
                }

                $ponentesUsuariosIds = $ponentesUsuarios->pluck('id')->map(fn ($id) => (int) $id)->all();

                $invitadosDirectos = $record->invitados ?? collect();
                $invitadosSesiones = $record->sesiones->flatMap->invitados;
                $invitados = $invitadosDirectos->merge($invitadosSesiones)->unique('id')->values();
                $invitadosIds = $invitados->pluck('id')->map(fn ($id) => (int) $id)->all();

                $responsables = $record->acuerdos->pluck('responsable')->filter()->unique('id')->values();
                $responsablesIds = $responsables->pluck('id')->map(fn ($id) => (int) $id)->all();
            @endphp

            <div class="participantes-grid">

                {{-- COLUMNA 1: PONENTES --}}
                <div class="custom-panel">
                    <div class="custom-panel-header">
                        <div>
                            <h3>Ponentes</h3>
                            <p>{{ $ponentesUsuarios->count() + $ponentesCargosNominales->count() }}</p>
                        </div>
                        <a href="{{ \App\Filament\Resources\ConsejoDireccions\ConsejoDireccionResource::getUrl('edit', ['record' => $record->id]) }}"
                           class="text-primary-600 hover:underline text-sm">
                            Editar temas
                        </a>
                    </div>
                    <ul class="custom-list">
                        @forelse($ponentesUsuarios as $p)
                            <li class="custom-list-item custom-list-item-center">
                                <div class="custom-avatar">{{ substr($p->name, 0, 1) }}</div>
                                <div class="custom-content">
                                    <h4>
                                        {{ $p->name }}
                                        <span class="badge-rol badge-ponente">Ponente</span>
                                        @if(in_array((int) $p->id, $invitadosIds, true))
                                            <span class="badge-rol badge-invitado">También invitado</span>
                                        @endif
                                        @if(in_array((int) $p->id, $miembrosIds, true))
                                            <span class="badge-rol badge-miembro">También miembro</span>
                                        @endif
                                    </h4>
                                    <p>{{ $p->cargo?->name ?? 'Sin cargo' }} · {{ $p->area?->name ?? 'Sin área' }}</p>
                                </div>
                            </li>
                        @endforeach

                        @foreach($ponentesCargosNominales as $c)
                            <li class="custom-list-item custom-list-item-center">
                                <div class="custom-avatar">{{ substr($c->name, 0, 1) }}</div>
                                <div class="custom-content">
                                    <h4>
                                        {{ $c->name }}
                                        <span class="badge-rol badge-ponente">Ponente (cargo)</span>
                                    </h4>
                                    <p>{{ $c->cargo->name }} · {{ $c->area->name ?? 'Sin área' }}</p>
                                </div>
                            </li>
                        @endforeach

                        @if($ponentesUsuarios->isEmpty() && $ponentesCargosNominales->isEmpty())
                            <li class="custom-list-item">
                                <p class="custom-empty">No hay ponentes registrados.</p>
                            </li>
                        @endif
                    </ul>
                </div>

                {{-- COLUMNA 2: RESPONSABLES --}}
                <div class="custom-panel">
                    <div class="custom-panel-header">
                        <div>
                            <h3>Responsables de Acuerdos</h3>
                            <p>{{ $responsables->count() }}</p>
                        </div>
                    </div>
                    <ul class="custom-list">
                        @forelse($responsables as $r)
                            <li class="custom-list-item custom-list-item-center">
                                <div class="custom-avatar">{{ substr($r->name, 0, 1) }}</div>
                                <div class="custom-content">
                                    <h4>
                                        {{ $r->name }}
                                        <span class="badge-rol badge-responsable">Responsable</span>
                                        @if(in_array((int) $r->id, $invitadosIds, true))
                                            <span class="badge-rol badge-invitado">También invitado</span>
                                        @endif
                                        @if(in_array((int) $r->id, $ponentesUsuariosIds, true))
                                            <span class="badge-rol badge-ponente">También ponente</span>
                                        @endif
                                    </h4>
                                    <p>{{ $r->cargo?->name ?? 'Sin cargo' }} · {{ $r->area?->name ?? 'Sin área' }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="custom-list-item">
                                <p class="custom-empty">No hay responsables de acuerdos.</p>
                            </li>
                        @endforelse
                    </ul>
                </div>

            </div>
        </div>

        <!-- PESTAÑA 4: MIEMBROS -->
        <div x-show="activeTab === 'miembros'" x-transition.opacity style="display: none;">
            @php
                $miembrosLista = \App\Models\User::where('es_miembro_consejo', true)->orderBy('name')->get();
            @endphp
            <div class="custom-panel">
                <div class="custom-panel-header">
                    <div>
                        <h3>Miembros del Consejo</h3>
                        <p>{{ $miembrosLista->count() }} miembros natos</p>
                    </div>
                    <a href="{{ \App\Filament\Resources\Users\UserResource::getUrl('index') }}"
                       class="text-primary-600 hover:underline text-sm">
                        Gestionar en Usuarios
                    </a>
                </div>
                <ul class="custom-list">
                    @forelse($miembrosLista as $m)
                        <li class="custom-list-item custom-list-item-center">
                            <div class="custom-avatar">{{ substr($m->name, 0, 1) }}</div>
                            <div class="custom-content">
                                <h4>
                                    {{ $m->name }}
                                    <span class="badge-rol badge-miembro">Miembro</span>
                                </h4>
                                <p>{{ $m->cargo?->name ?? 'Sin cargo' }} · {{ $m->area?->name ?? 'Sin área' }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="custom-list-item">
                            <p class="custom-empty">No hay miembros marcados.</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <!-- PESTAÑA 5: INVITADOS -->
        <div x-show="activeTab === 'invitados'" x-transition.opacity style="display: none;">
            @php
                $invitadosDirectos = $record->invitados ?? collect();
                $invitadosSesiones = $record->sesiones->flatMap->invitados;
                $invitadosLista = $invitadosDirectos->merge($invitadosSesiones)->unique('id')->values();
            @endphp
            <div class="custom-panel">
                <div class="custom-panel-header">
                    <div>
                        <h3>Invitados</h3>
                        <p>{{ $invitadosLista->count() }} invitados al consejo</p>
                    </div>
                    <x-filament::button
                        color="success"
                        size="sm"
                        icon="heroicon-m-user-plus"
                        wire:click="mountAction('agregar_invitados')"
                    >
                        Agregar invitados
                    </x-filament::button>
                </div>
                <ul class="custom-list">
                    @forelse($invitadosLista as $i)
                        <li class="custom-list-item custom-list-item-center">
                            <div class="custom-avatar">{{ substr($i->name, 0, 1) }}</div>
                            <div class="custom-content">
                                <h4>
                                    {{ $i->name }}
                                    <span class="badge-rol badge-invitado">Invitado</span>
                                </h4>
                                <p>{{ $i->cargo?->name ?? 'Sin cargo' }} · {{ $i->area?->name ?? 'Sin área' }}</p>
                            </div>
                            <x-filament::button
                                color="danger"
                                size="xs"
                                icon="heroicon-m-trash"
                                wire:click="mountAction('eliminar_invitado', { user_id: {{ $i->id }} })"
                            >
                                Eliminar
                            </x-filament::button>
                        </li>
                    @empty
                        <li class="custom-list-item">
                            <p class="custom-empty">No hay invitados en este consejo.</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

    </div>

    <x-filament-actions::modals />

</x-filament-panels::page>