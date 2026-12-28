<?php

use App\Models\ChumanoCargo;
use App\Models\PlanTema;
use App\Models\PlanTematico;
use App\Models\PlantillaConsejoPunto;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Livewire\Component;

new class extends Component implements HasForms, HasActions {
    use InteractsWithForms;
    use InteractsWithActions;

    public ?int $consejoId = null;
    public array $temas = [];
    public bool $showModal = false;
    public ?array $data = [];

    public function mount(?int $consejoId = null): void
    {
        $this->consejoId = $consejoId;
        
        if ($this->consejoId) {
            $this->cargarTemasBD();
        } else {
            $this->temas = session()->get('temas_temporales_' . auth()->id(), []);
        }
        
        $this->form->fill();
        $this->emitirTemas();
    }

    public function cargarTemasBD(): void
    {
        $this->temas = PlanTema::where('consejo_direccion_id', $this->consejoId)
            ->orderBy('orden')
            ->get()
            ->toArray();
    }

    public function getPuntosFijosProperty()
    {
        return PlantillaConsejoPunto::activos()
            ->paraArea($this->consejoId ? \App\Models\ConsejoDireccion::find($this->consejoId)?->area_id : null)
            ->orderBy('orden')
            ->get();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('titulo')
                    ->label('Título del tema')
                    ->required()
                    ->maxLength(255)
                    ->extraInputAttributes(['list' => 'lista-temas-disponibles'])
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set) {
                        if ($state) {
                            $tema = PlanTematico::where('titulo', $state)->first();
                            if ($tema) {
                                $set('cargo_id', $tema->cargo_id);
                            }
                        }
                    }),
                Select::make('area_id')
                    ->label('Área (opcional)')
                    ->options(\App\Models\Area::pluck('name', 'id')->toArray())
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(fn (callable $set) => $set('cargo_id', null)),
                Select::make('cargo_id')
                    ->label('Ponente / Cargo')
                    ->options(function (callable $get) {
                        $areaId = $get('area_id');
                        if (!$areaId) {
                            return ChumanoCargo::pluck('name', 'id')->toArray();
                        }
                        return ChumanoCargo::whereHas('areas', function ($query) use ($areaId) {
                            $query->where('chumano_areas.id', $areaId);
                        })->pluck('name', 'id')->toArray();
                    })
                    ->searchable()
                    ->required(),
                Select::make('categoria')
                    ->label('Clasificación')
                    ->options([
                        'general' => 'Actividad General',
                        'consejo' => 'Actividad del Consejo',
                        'area' => 'Actividad del Área',
                    ])
                    ->default('general'),
            ])
            ->statePath('data');
    }

    public function abrirModal(): void
    {
        $this->data = [];
        $this->form->fill();
        $this->showModal = true;
    }

    public function cerrarModal(): void
    {
        $this->showModal = false;
        $this->data = [];
    }

    public function guardarTema(): void
    {
        $data = $this->form->getState();
        
        $temasAgregados = collect($this->temas)->pluck('titulo')->toArray();
        $temasPermanentes = PlantillaConsejoPunto::activos()->pluck('titulo')->toArray();
        $temasExcluidos = array_merge($temasAgregados, $temasPermanentes);

        if (in_array($data['titulo'], $temasExcluidos)) {
            return; 
        }

        if ($this->consejoId) {
            $orden = PlanTema::where('consejo_direccion_id', $this->consejoId)->max('orden') + 1;
            
            PlanTema::create([
                'consejo_direccion_id' => $this->consejoId,
                'titulo' => $data['titulo'],
                'area_id' => $data['area_id'] ?? null,
                'cargo_id' => $data['cargo_id'],
                'categoria' => $data['categoria'] ?? 'general',
                'orden' => $orden,
            ]);
            
            $this->cargarTemasBD();
        } else {
            $this->temas[] = [
                'id' => uniqid(),
                'titulo' => $data['titulo'],
                'area_id' => $data['area_id'] ?? null,
                'cargo_id' => $data['cargo_id'],
                'categoria' => $data['categoria'] ?? 'general',
                'orden' => count($this->temas) + 1,
            ];
            
            session()->put('temas_temporales_' . auth()->id(), $this->temas);
        }
        
        $this->cerrarModal();
        $this->emitirTemas();
    }

    public function eliminarTema($temaId): void
    {
        if ($this->consejoId) {
            PlanTema::find($temaId)?->delete();
            $this->cargarTemasBD();
        } else {
            $this->temas = array_filter($this->temas, fn($t) => $t['id'] != $temaId);
            $this->temas = array_values($this->temas);
            session()->put('temas_temporales_' . auth()->id(), $this->temas);
        }
        $this->emitirTemas();
    }

    private function emitirTemas(): void
    {
        $this->dispatch('temasActualizados', temas: $this->temas);
    }
};
?>

{{-- VISTA UNIFICADA (Fijos + Manuales) --}}
<div>
    <div class="temas-consejo__panel">
        <ol class="temas-consejo__lista">

            {{-- 1. TEMAS FIJOS --}}
            @foreach($this->puntosFijos as $punto)
                <li class="temas-consejo__item temas-consejo__item--fijo">
                    <div>
                        <strong class="temas-consejo__titulo">{{ $punto->titulo }}</strong>
                        <span class="temas-consejo__categoria">(Fijo)</span>
                    </div>
                    <span class="temas-consejo__meta">Ponente: {{ $punto->ponente_cargo }}</span>
                </li>
            @endforeach

            {{-- 2. TEMAS MANUALES --}}
            @foreach($temas as $tema)
                <li class="temas-consejo__item">
                    <div>
                        <strong class="temas-consejo__titulo">{{ $tema['titulo'] }}</strong>
                        @if($tema['categoria'] ?? null)
                            <span class="temas-consejo__categoria">({{ ucfirst($tema['categoria']) }})</span>
                        @endif
                    </div>
                    <button type="button" wire:click="eliminarTema('{{ $tema['id'] }}')" class="temas-consejo__quitar">
                        Eliminar
                    </button>
                </li>
            @endforeach

        </ol>

        @if($this->puntosFijos->isEmpty() && count($temas) === 0)
            <p class="temas-consejo__vacio">No hay temas registrados.</p>
        @endif
    </div>

    <button type="button" wire:click="abrirModal" class="temas-consejo__nuevo">
        + Añadir Tema
    </button>

    @if($showModal)
        <div class="temas-consejo__modal">
            <div class="temas-consejo__dialogo">
                <h3 class="temas-consejo__dialogo-titulo">Nuevo Tema del Consejo</h3>
                
                {{ $this->form }}
                
                {{-- 🔑 DATALIST CON LAS SUGERENCIAS --}}
                <datalist id="lista-temas-disponibles">
                    @php
                        $temasAgregados = collect($temas)->pluck('titulo')->toArray();
                        $temasPermanentes = \App\Models\PlantillaConsejoPunto::activos()->pluck('titulo')->toArray();
                        $temasExcluidos = array_merge($temasAgregados, $temasPermanentes);
                        $sugerencias = \App\Models\PlanTematico::whereNotIn('titulo', $temasExcluidos)->pluck('titulo')->toArray();
                    @endphp
                    @foreach($sugerencias as $sugerencia)
                        <option value="{{ $sugerencia }}"></option>
                    @endforeach
                </datalist>
                
                <div class="temas-consejo__acciones">
                    <button type="button" wire:click="cerrarModal" class="temas-consejo__cancelar">
                        Cancelar
                    </button>
                    <button type="button" wire:click="guardarTema" class="temas-consejo__nuevo">
                        Guardar Tema
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- 🔑 PUENTE: Enviamos los datos al campo oculto de Filament --}}
<script>
    document.addEventListener('livewire:initialized', () => {
        Livewire.on('temasActualizados', (event) => {
            let hiddenInput = document.querySelector('input[name="data.temas_manuales_preview"]');
            if (hiddenInput) {
                hiddenInput.value = JSON.stringify(event.temas);
                hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    });
</script>