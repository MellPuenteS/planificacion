<?php

use Livewire\Component;

new class extends Component {
    public int $anio = 2026;
    public int $mesSeleccionado = 11;
    public string $filtroTipo = 'all';

    /** Meses del año (visual, sin lógica). */
    public array $meses = [
        1  => ['corto' => 'E', 'planes' => 2, 'activo' => true,  'label' => 'Enero 2026'],
        2  => ['corto' => 'F', 'planes' => 3, 'activo' => true,  'label' => 'Febrero 2026'],
        3  => ['corto' => 'M', 'planes' => 2, 'activo' => true,  'label' => 'Marzo 2026'],
        4  => ['corto' => 'A', 'planes' => 4, 'activo' => true,  'label' => 'Abril 2026'],
        5  => ['corto' => 'M', 'planes' => 3, 'activo' => true,  'label' => 'Mayo 2026'],
        6  => ['corto' => 'J', 'planes' => 2, 'activo' => true,  'label' => 'Junio 2026'],
        7  => ['corto' => 'J', 'planes' => 2, 'activo' => true,  'label' => 'Julio 2026'],
        8  => ['corto' => 'A', 'planes' => 1, 'activo' => true,  'label' => 'Agosto 2026'],
        9  => ['corto' => 'S', 'planes' => 3, 'activo' => true,  'label' => 'Septiembre 2026'],
        10 => ['corto' => 'O', 'planes' => 4, 'activo' => true,  'label' => 'Octubre 2026'],
        11 => ['corto' => 'N', 'planes' => 4, 'activo' => true,  'label' => 'Noviembre 2026'],
        12 => ['corto' => 'D', 'planes' => 0, 'activo' => false, 'label' => 'Diciembre 2026'],
    ];

    /** Planes de muestra (visual, sin BD). */
    public array $planes = [
        [
            'id' => 1, 'tipo' => 'mensual',
            'titulo' => 'Plan mensual · Departamento Económico Productivo',
            'subtitulo' => 'Noviembre 2026 · 8 actividades',
            'estado' => 'activo', 'estado_label' => 'Activo',
            'porcentaje' => 62, 'cumplidas' => 5, 'total' => 8,
            'barra' => '',
        ],
        [
            'id' => 2, 'tipo' => 'mensual',
            'titulo' => 'Plan mensual · UJC Provincial',
            'subtitulo' => 'Noviembre 2026 · 6 actividades',
            'estado' => 'revision', 'estado_label' => 'En revisión',
            'porcentaje' => 45, 'cumplidas' => 3, 'total' => 6,
            'barra' => 'info',
        ],
        [
            'id' => 3, 'tipo' => 'mensual',
            'titulo' => 'Plan mensual · Escuela de Cuadros',
            'subtitulo' => 'Noviembre 2026 · 4 actividades',
            'estado' => 'borrador', 'estado_label' => 'Borrador',
            'porcentaje' => 18, 'cumplidas' => 1, 'total' => 4,
            'barra' => 'warn',
        ],
        [
            'id' => 4, 'tipo' => 'individual',
            'titulo' => 'Plan individual · Ramón Domínguez',
            'subtitulo' => 'Secretariado · 5 actividades',
            'estado' => 'activo', 'estado_label' => 'Activo',
            'porcentaje' => 80, 'cumplidas' => 4, 'total' => 5,
            'barra' => '',
        ],
        [
            'id' => 5, 'tipo' => 'individual',
            'titulo' => 'Plan individual · Marta Cruz',
            'subtitulo' => 'Dirección Económica · 7 actividades',
            'estado' => 'activo', 'estado_label' => 'Activo',
            'porcentaje' => 57, 'cumplidas' => 4, 'total' => 7,
            'barra' => '',
        ],
        [
            'id' => 6, 'tipo' => 'individual',
            'titulo' => 'Plan individual · Jorge Peña',
            'subtitulo' => 'Escuela de Cuadros · 3 actividades',
            'estado' => 'atrasado', 'estado_label' => 'Atrasado',
            'porcentaje' => 22, 'cumplidas' => 0, 'total' => 3,
            'barra' => 'danger',
        ],
    ];

    public function seleccionarMes(int $mes): void
    {
        $this->mesSeleccionado = $mes;
    }

    public function cambiarFiltro(string $tipo): void
    {
        $this->filtroTipo = $tipo;
    }

    public function planesFiltrados(): array
    {
        return array_values(array_filter(
            $this->planes,
            fn (array $p): bool => $this->filtroTipo === 'all' || $p['tipo'] === $this->filtroTipo,
        ));
    }

    public function labelMes(): string
    {
        return $this->meses[$this->mesSeleccionado]['label'] ?? '';
    }
};
?>

<svg hidden aria-hidden="true">
    <symbol id="pm-i-dl"    viewBox="0 0 24 24"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></symbol>
    <symbol id="pm-i-plus"  viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="pm-i-file"  viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6zM14 3v4h4"/></symbol>
    <symbol id="pm-i-users" viewBox="0 0 24 24"><path d="M9 11a4 4 0 100-8 4 4 0 000 8zM2 21c0-3.9 3.1-7 7-7s7 3.1 7 7M17 4a3 3 0 010 6M18 21c0-2.5-.9-4.8-2.4-6.5"/></symbol>
</svg>

<style>
.pm-view{
    color:var(--ap-text);font-size:14px;line-height:1.5;padding-bottom:60px;
}
.pm-view *,.pm-view *::before,.pm-view *::after{box-sizing:border-box}
.pm-view h1,.pm-view h3,.pm-view h4,.pm-view p{margin:0}
.pm-view svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;flex:none}
.pm-view .wrap{max-width:1120px;margin:0 auto;padding:22px 24px 0}
.pm-view .bc{font-size:11.5px;color:var(--ap-dim);margin-bottom:5px}
.pm-view .bc b{color:var(--ap-muted);font-weight:400}
.pm-view .page-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:16px}
.pm-view .page-head h1{font-size:23px;font-weight:600;letter-spacing:-.02em;color:var(--ap-text)}
.pm-view .page-head .sub{font-size:12.5px;color:var(--ap-muted);margin-top:4px}
.pm-view .page-actions{display:flex;gap:8px;flex-wrap:wrap}
.pm-view .btn{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:500;padding:7px 13px;border-radius:var(--ap-radius-sm);border:1px solid transparent;cursor:pointer;background:none;transition:.15s;white-space:nowrap;color:inherit;font-family:inherit}
.pm-view .btn svg{width:15px;height:15px}
.pm-view .btn-p{background:var(--ap-brand-solid);color:var(--color-white)}
.pm-view .btn-p:hover{background:var(--ap-brand-solid-hover)}
.pm-view .btn-s{background:var(--ap-s2);border-color:var(--ap-border);color:var(--ap-text)}
.pm-view .btn-s:hover{background:var(--ap-s3)}
.pm-view .panel{background:var(--ap-surface);border:1px solid var(--ap-border);border-radius:var(--ap-radius-lg);overflow:hidden}
.pm-view .panel-h{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 16px;border-bottom:1px solid var(--ap-border);flex-wrap:wrap}
.pm-view .panel-h--plain{padding:18px 0 12px;border:0}
.pm-view .panel-h h3{font-size:14px;font-weight:600;letter-spacing:-.01em;color:var(--ap-text)}
.pm-view .panel-h p{font-size:12px;color:var(--ap-muted);margin-top:2px}
.pm-view .panel-b{padding:16px}
.pm-view .chip{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:500;padding:3px 9px;border-radius:var(--ap-radius-pill);border:1px solid transparent;white-space:nowrap}
.pm-view .chip i{width:5px;height:5px;border-radius:50%;background:currentColor;flex:none}
.pm-view .chip.ok{background:var(--ap-okb);color:var(--ap-ok);border-color:color-mix(in srgb,var(--ap-ok) 24%,transparent)}
.pm-view .chip.info{background:var(--ap-infob);color:var(--ap-info);border-color:color-mix(in srgb,var(--ap-info) 22%,transparent)}
.pm-view .chip.warn{background:var(--ap-warnb);color:var(--ap-warn);border-color:color-mix(in srgb,var(--ap-warn) 22%,transparent)}
.pm-view .chip.bad{background:var(--ap-badb);color:var(--ap-bad);border-color:color-mix(in srgb,var(--ap-bad) 24%,transparent)}
.pm-view .chip.mut{background:var(--ap-s2);color:var(--ap-muted);border-color:var(--ap-border)}
.pm-view .strip{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:6px}
.pm-view .mo{border:0;background:none;padding:0;text-align:center;cursor:pointer;color:inherit;font-family:inherit}
.pm-view .mo em{display:block;font-style:normal;font-size:10.5px;color:var(--ap-dim);margin-bottom:4px}
.pm-view .mo b{display:block;height:32px;line-height:32px;border-radius:var(--ap-radius-xs);background:var(--ap-s2);font-size:11.5px;font-weight:500;color:var(--ap-dim);transition:.15s}
.pm-view .mo.a b{background:var(--ap-brand-soft);color:var(--ap-brand);border:1px solid color-mix(in srgb,var(--ap-brand) 28%,transparent)}
.pm-view .mo:hover b{background:var(--ap-s3)}
.pm-view .mo.cur em{color:var(--ap-brand);font-weight:600}
.pm-view .mo.sel b{outline:2px solid var(--ap-brand);outline-offset:1px}
.pm-view .seg{display:inline-flex;background:var(--ap-s2);border:1px solid var(--ap-border);border-radius:var(--ap-radius-sm);padding:3px;gap:2px}
.pm-view .seg button{border:0;background:none;color:var(--ap-muted);font-size:12.5px;padding:6px 14px;border-radius:var(--ap-radius-xs);cursor:pointer;transition:.15s;font:inherit}
.pm-view .seg button.on{background:var(--ap-surface);color:var(--ap-text);box-shadow:var(--ap-shadow-sm)}
.pm-view .pgrid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.pm-view .pcard{background:var(--ap-surface);border:1px solid var(--ap-border);border-radius:var(--ap-radius);padding:15px;transition:.15s}
.pm-view .pcard:hover{border-color:var(--ap-border-strong);transform:translateY(-1px);box-shadow:var(--ap-shadow-sm)}
.pm-view .pcard-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:11px}
.pm-view .pcard-ic{width:32px;height:32px;border-radius:var(--ap-radius-sm);background:var(--ap-brand-soft);color:var(--ap-brand);display:grid;place-items:center}
.pm-view .pcard-ic svg{width:16px;height:16px}
.pm-view .pcard h4{font-size:13.5px;font-weight:600;line-height:1.35;letter-spacing:-.01em;color:var(--ap-text)}
.pm-view .pcard-sub{font-size:11.5px;color:var(--ap-muted);margin:4px 0 12px}
.pm-view .pcard-foot{display:flex;justify-content:space-between;font-size:11px;color:var(--ap-muted);margin-top:8px}
.pm-view .pcard-foot b{color:var(--ap-text);font-weight:500}
.pm-view .pb{height:6px;border-radius:var(--ap-radius-pill);background:var(--ap-s3);overflow:hidden}
.pm-view .pb i{display:block;height:100%;border-radius:var(--ap-radius-pill);background:var(--ap-brand);transition:width .4s}
.pm-view .pb.warn i{background:var(--ap-warn)}
.pm-view .pb.danger i{background:var(--ap-bad)}
.pm-view .pb.info i{background:var(--ap-info)}
.pm-view .empty{display:flex;flex-direction:column;align-items:center;gap:8px;padding:44px 20px;text-align:center;grid-column:1/-1}
.pm-view .empty .ic{width:46px;height:46px;border-radius:50%;background:var(--ap-s2);display:grid;place-items:center;color:var(--ap-muted);margin-bottom:4px}
.pm-view .empty h4{font-size:13.5px;font-weight:500;color:var(--ap-text)}
.pm-view .empty p{font-size:12px;color:var(--ap-muted);max-width:330px}
@media (max-width:1000px){.pm-view .pgrid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:640px){
    .pm-view .wrap{padding:16px 14px 0}
    .pm-view .pgrid{grid-template-columns:1fr}
    .pm-view .page-head h1{font-size:20px}
    .pm-view .mo b{height:27px;line-height:27px;font-size:10.5px}
    .pm-view .mo em{font-size:9px}
    .pm-view .strip{gap:4px}
}
</style>

<div class="pm-view">
    <div class="wrap">

        {{-- ===== CABECERA ===== --}}
        <div class="page-head">
            <div>
                <div class="bc">Planificación / <b>Planes mensuales e individuales</b></div>
                <h1>Planes mensuales e individuales</h1>
                <p class="sub">Ejecución mensual por área y por responsable · {{ $this->labelMes() }}</p>
            </div>
            <div class="page-actions">
                <button type="button" class="btn btn-s"><svg><use href="#pm-i-dl"/></svg>Exportar</button>
                <button type="button" class="btn btn-p"><svg><use href="#pm-i-plus"/></svg>Nuevo plan</button>
            </div>
        </div>

        {{-- ===== SELECTOR DE MES ===== --}}
        <div class="panel">
            <div class="panel-h">
                <div>
                    <h3>Selecciona el mes</h3>
                    <p>Los meses con planes registrados aparecen resaltados</p>
                </div>
                <span class="chip mut"><i></i>12 meses del año {{ $anio }}</span>
            </div>
            <div class="panel-b">
                <div class="strip">
                    @foreach ($meses as $num => $m)
                        <button type="button"
                                wire:key="mes-{{ $num }}"
                                class="mo {{ $m['activo'] ? 'a' : '' }} {{ $num === 11 ? 'cur' : '' }} {{ $num === $mesSeleccionado ? 'sel' : '' }}"
                                wire:click="seleccionarMes({{ $num }})">
                            <em>{{ $m['corto'] }}</em>
                            <b>{{ $m['planes'] }}</b>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ===== SEGMENTADO + RESUMEN ===== --}}
        <div class="panel-h panel-h--plain">
            <div class="seg">
                <button type="button"
                        class="{{ $filtroTipo === 'all' ? 'on' : '' }}"
                        wire:click="cambiarFiltro('all')">Todos</button>
                <button type="button"
                        class="{{ $filtroTipo === 'mensual' ? 'on' : '' }}"
                        wire:click="cambiarFiltro('mensual')">Mensuales</button>
                <button type="button"
                        class="{{ $filtroTipo === 'individual' ? 'on' : '' }}"
                        wire:click="cambiarFiltro('individual')">Individuales</button>
            </div>
            <span class="chip ok"><i></i>{{ count($this->planesFiltrados()) }} planes activos en {{ strtolower(explode(' ', $this->labelMes())[0]) }}</span>
        </div>

        {{-- ===== GRID DE PLANES ===== --}}
        <div class="pgrid">
            @forelse ($this->planesFiltrados() as $plan)
                <article class="pcard" wire:key="plan-{{ $plan['id'] }}">
                    <div class="pcard-top">
                        <span class="pcard-ic">
                            <svg><use href="#{{ $plan['tipo'] === 'individual' ? 'pm-i-users' : 'pm-i-file' }}"/></svg>
                        </span>
                        <span class="chip {{ match($plan['estado']) {
                            'activo'   => 'ok',
                            'revision' => 'info',
                            'borrador' => 'warn',
                            'atrasado' => 'bad',
                            default    => 'mut',
                        } }}"><i></i>{{ $plan['estado_label'] }}</span>
                    </div>
                    <h4>{{ $plan['titulo'] }}</h4>
                    <p class="pcard-sub">{{ $plan['subtitulo'] }}</p>
                    <div class="pb {{ $plan['barra'] }}"><i style="width:{{ $plan['porcentaje'] }}%"></i></div>
                    <div class="pcard-foot">
                        <span>{{ $plan['porcentaje'] }}% ejecutado</span>
                        <span><b>{{ $plan['cumplidas'] }}/{{ $plan['total'] }}</b> cumplidas</span>
                    </div>
                </article>
            @empty
                <div class="empty">
                    <span class="ic"><svg><use href="#pm-i-file"/></svg></span>
                    <h4>No hay planes para este filtro</h4>
                    <p>Prueba con otro tipo de plan o cambia el mes seleccionado.</p>
                </div>
            @endforelse
        </div>

    </div>
</div>