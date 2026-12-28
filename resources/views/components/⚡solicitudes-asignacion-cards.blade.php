<?php

use App\Models\SolicitudAsignacion;
use App\Services\Hierarchy\ActivityAssignmentService;
use Livewire\Component;

new class extends Component {
    public string $filtro = 'all';
    public ?int $rechazandoId = null;
    public string $motivoRechazo = '';

    // Propiedades para los datos (esto reemplaza al render())
    public $solicitudes = [];
    public $totalPendientes = 0;
    public $totalAprobadas = 0;
    public $totalRechazadas = 0;

    public function mount(): void
    {
        $this->cargarSolicitudes();
    }

    public function setFiltro(string $filtro): void
    {
        $this->filtro = $filtro;
        $this->cargarSolicitudes();
    }

    public function aprobar(int $id): void
    {
        $solicitud = SolicitudAsignacion::findOrFail($id);
        
        if (!auth()->user()->hasRole('administrador') && auth()->id() !== $solicitud->destinatario_id) {
            abort(403);
        }

        try {
            app(ActivityAssignmentService::class)->aceptarSolicitud($solicitud);
            $this->cargarSolicitudes(); // Recargar datos tras aprobar
            $this->dispatch('notify', ['message' => 'Solicitud aprobada correctamente.', 'type' => 'success']);
        } catch (\Exception $e) {
            $this->dispatch('notify', ['message' => $e->getMessage(), 'type' => 'danger']);
        }
    }

    public function abrirModalRechazo(int $id): void
    {
        $this->rechazandoId = $id;
        $this->motivoRechazo = '';
    }

    public function confirmarRechazo(): void
    {
        $this->validate(['motivoRechazo' => 'required|string|min:5']);

        $solicitud = SolicitudAsignacion::findOrFail($this->rechazandoId);
        
        if (!auth()->user()->hasRole('administrador') && auth()->id() !== $solicitud->destinatario_id) {
            abort(403);
        }

        try {
            app(ActivityAssignmentService::class)->rechazarSolicitud($solicitud, $this->motivoRechazo);
            $this->rechazandoId = null;
            $this->motivoRechazo = '';
            $this->cargarSolicitudes(); // Recargar datos tras rechazar
            $this->dispatch('notify', ['message' => 'Solicitud rechazada.', 'type' => 'danger']);
        } catch (\Exception $e) {
            $this->dispatch('notify', ['message' => $e->getMessage(), 'type' => 'danger']);
        }
    }

    public function cancelarRechazo(): void
    {
        $this->rechazandoId = null;
        $this->motivoRechazo = '';
    }

    private function cargarSolicitudes(): void
    {
        $query = SolicitudAsignacion::query()
            ->with(['actividadOrigen', 'asignador.area', 'destinatario'])
            ->latest();

        if (!auth()->user()->hasRole('administrador')) {
            $query->where('destinatario_id', auth()->id());
        }

        $this->totalPendientes = (clone $query)->where('estado', 'pendiente')->count();
        $this->totalAprobadas = (clone $query)->where('estado', 'aceptada')->count();
        $this->totalRechazadas = (clone $query)->where('estado', 'rechazada')->count();

        if ($this->filtro !== 'all') {
            // Nota: en BD guardas 'aceptada', pero en el filtro usas 'aprobada', unifiquemos
            $estadoBusqueda = $this->filtro === 'aprobada' ? 'aceptada' : $this->filtro;
            $query->where('estado', $estadoBusqueda);
        }

        $this->solicitudes = $query->get();
    }
};
?>

<div class="solicitudes-view">
    {{-- KPIs --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="k">⏳ Pendientes</div>
            <div class="v warn">{{ $totalPendientes }}</div>
            <div class="f">esperan tu aprobación</div>
        </div>
        <div class="stat-card">
            <div class="k">✅ Aprobadas</div>
            <div class="v ok">{{ $totalAprobadas }}</div>
            <div class="f">en los últimos 30 días</div>
        </div>
        <div class="stat-card">
            <div class="k">⚠️ Rechazadas</div>
            <div class="v bad">{{ $totalRechazadas }}</div>
            <div class="f">con observaciones</div>
        </div>
        <div class="stat-card">
            <div class="k">🎯 Total</div>
            <div class="v info">{{ $totalPendientes + $totalAprobadas + $totalRechazadas }}</div>
            <div class="f">solicitudes históricas</div>
        </div>
    </div>

    {{-- Pestañas de filtro --}}
    <div class="tabs-bar">
        <button class="tab-btn {{ $filtro === 'all' ? 'active' : '' }}" wire:click="setFiltro('all')">
            Todas <span>{{ $totalPendientes + $totalAprobadas + $totalRechazadas }}</span>
        </button>
        <button class="tab-btn {{ $filtro === 'pendiente' ? 'active' : '' }}" wire:click="setFiltro('pendiente')">
            Pendientes <span>{{ $totalPendientes }}</span>
        </button>
        <button class="tab-btn {{ $filtro === 'aprobada' ? 'active' : '' }}" wire:click="setFiltro('aprobada')">
            Aprobadas <span>{{ $totalAprobadas }}</span>
        </button>
        <button class="tab-btn {{ $filtro === 'rechazada' ? 'active' : '' }}" wire:click="setFiltro('rechazada')">
            Rechazadas <span>{{ $totalRechazadas }}</span>
        </button>
    </div>

    {{-- Lista de Tarjetas --}}
    <div>
        @forelse($solicitudes as $solicitud)
            <article class="req-card">
                <div class="req-avatar">{{ strtoupper(substr($solicitud->asignador->name ?? '?', 0, 2)) }}</div>
                <div class="req-content">
                    <div class="req-card-head">
                        <h4>{{ $solicitud->actividadOrigen->descripcion ?? 'Actividad eliminada' }}</h4>
                        @if($solicitud->estado === 'pendiente')
                            <span class="chip warn"><i></i>Pendiente</span>
                        @elseif($solicitud->estado === 'aceptada')
                            <span class="chip ok"><i></i>Aprobada</span>
                        @else
                            <span class="chip bad"><i></i>Rechazada</span>
                        @endif
                    </div>
                    <p class="req-meta">
                        Solicita <b>{{ $solicitud->asignador->name ?? 'Desconocido' }}</b> · {{ $solicitud->asignador->area?->name ?? 'Sin área' }} · {{ $solicitud->created_at->diffForHumans() }}
                    </p>
                    <div class="req-tags">
                        <span class="req-tag">📁 {{ $solicitud->actividadOrigen->capitulo ?? 'Sin capítulo' }}</span>
                        @if($solicitud->actividadOrigen->fecha_inicio)
                            <span class="req-tag">📅 Fecha: {{ $solicitud->actividadOrigen->fecha_inicio->format('d/m/Y') }}</span>
                        @endif
                        <span class="req-tag">Para: {{ $solicitud->destinatario->name ?? 'Desconocido' }}</span>
                    </div>
                    @if($solicitud->estado === 'rechazada' && $solicitud->motivo_rechazo)
                        <p class="req-note">Motivo del rechazo: {{ $solicitud->motivo_rechazo }}</p>
                    @endif
                </div>
                
                <div class="req-actions">
                    @if($solicitud->estado === 'pendiente')
                        <button class="btn btn-success" wire:click="aprobar({{ $solicitud->id }})" wire:loading.attr="disabled">
                            ✅ Aprobar
                        </button>
                        <button class="btn btn-danger" wire:click="abrirModalRechazo({{ $solicitud->id }})">
                            ❌ Rechazar
                        </button>
                    @else
                        <span class="chip mut">Procesada</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <h3>No hay solicitudes</h3>
                <p>No se encontraron solicitudes en esta categoría.</p>
            </div>
        @endforelse
    </div>

    {{-- Modal de Rechazo --}}
    @if($rechazandoId)
        <div class="modal-overlay" wire:click.self="cancelarRechazo">
            <div class="modal-content">
                <h3>Motivo del rechazo</h3>
                <p class="modal-ayuda">Explica brevemente por qué no puedes aceptar esta solicitud.</p>
                <textarea wire:model="motivoRechazo" placeholder="Ej: Coincide en fecha con otra actividad..."></textarea>
                @error('motivoRechazo') <span class="form-error">{{ $message }}</span> @enderror
                <div class="modal-actions">
                    <button class="btn btn-ghost" wire:click="cancelarRechazo">Cancelar</button>
                    <button class="btn btn-danger" wire:click="confirmarRechazo">Confirmar Rechazo</button>
                </div>
            </div>
        </div>
    @endif
</div>