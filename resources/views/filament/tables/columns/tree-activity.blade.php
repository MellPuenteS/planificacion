@php
    $record = $getRecord();
    $ruta = (string) ($record->ruta ?? '');
    $esCandidata = $record instanceof \App\Models\ActividadCandidata;
    $categoria = $record->categoria ?? $record->nivel ?? 'activity';
    $esSinUbicar = $record instanceof \App\Models\Actividad
        && ! $record->solo_lectura
        && $record->parent_id === null
        && $record->estructura_nodo_id === null
        && blank($record->capitulo)
        && blank($record->grupo);

    // En las candidatas la ruta incluye como primer segmento el nombre de la
    // hoja del documento (por ejemplo "xlworksheetssheet1xml"), que no es un
    // nivel del árbol. En las actividades del plan se usa el nivel, porque la
    // estructura fija se guarda sin ese prefijo y con otra profundidad.
    if ($esCandidata) {
        $depth = $ruta === ''
            ? match ($categoria) {
                'capitulo', 'chapter' => 0,
                'grupo', 'group' => 1,
                'actividad', 'activity' => 2,
                'subactividad', 'task' => 3,
                default => 0,
            }
            : max(0, substr_count($ruta, '/') - 1);
    } elseif ($esSinUbicar) {
        $depth = 0;
    } else {
        $depth = match ($categoria) {
            'capitulo', 'chapter' => 0,
            'grupo', 'group' => 1,
            'subgrupo', 'subgroup' => 2,
            'subactividad', 'task' => 3,
            default => 2,
        };
    }

    $icon = match ($categoria) {
        'chapter', 'capitulo' => '📕 ',
        'group', 'grupo'       => '📁 ',
        'subgroup', 'subgrupo' => '🗂️ ',
        'task', 'subactividad' => '📄 ',
        'note'                 => '📝 ',
        default                => '📃 ',
    };

    $hasChildren = $record->children->isNotEmpty();
    $isChecked   = $esCandidata ? (bool) $record->seleccionada : false;
    $isManual    = $esCandidata && ($record->seleccion ?? null) === 'manual';
    $isGenerada  = $esCandidata && $record->estado === \App\Models\ActividadCandidata::ESTADO_GENERADA;

    // Agrupa el árbol por documento (o plan) para que al plegar una rama no
    // se oculten filas de otro documento que comparten la misma ruta.
    $grupoId = $record->documento_planificacion_id ?? $record->plan_trabajo_id ?? '';

    $texto = $record->descripcion ?? $record->actividad ?? '';
@endphp

<div class="tree-cell" data-ruta="{{ $ruta }}" data-grupo="{{ $grupoId }}">
    {{-- Indentación por nivel --}}
    <span class="tree-indent" style="width: {{ $depth * 18 }}px;"></span>

    {{-- Botón +/− --}}
    @if($hasChildren)
        <span class="tree-toggle"
              title="Plegar o desplegar"
              onclick="event.preventDefault(); event.stopPropagation(); toggleTreeRow(this, {{ \Illuminate\Support\Js::from($ruta) }}, {{ \Illuminate\Support\Js::from($grupoId) }}); return false;">
            −
        </span>
    @else
        <span class="tree-toggle-spacer"></span>
    @endif

    {{-- Checkbox (Solo en Candidatas) --}}
    @if($esCandidata)
        <input type="checkbox"
               class="custom-checkbox {{ $isManual ? 'manual-add' : '' }}"
               {{ $isChecked ? 'checked' : '' }}
               {{ $isGenerada ? 'disabled' : '' }}
               onclick="event.stopPropagation();"
               x-on:change="$wire.call('toggleSeleccion', {{ $record->id }}, $event.target.checked)">
    @endif

    {{-- Texto con icono --}}
    <span class="tree-text">{{ $icon }}{{ $texto }}</span>

    @if ($record instanceof \App\Models\Actividad && $record->nivel === 'grupo' && filled($record->distintivo))
        <span class="ml-2 inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/50 dark:text-green-200">
            {{ $record->distintivo }}
        </span>
    @endif

    @if($esSinUbicar)
        <span class="ml-2 rounded bg-green-100 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide text-green-700 dark:bg-green-900/50 dark:text-green-200">
            sin capítulo/grupo
        </span>
    @endif
</div>
