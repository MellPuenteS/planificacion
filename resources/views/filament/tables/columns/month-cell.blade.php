@php
    $record = $getRecord();
    $occurrences = collect();

    if ($record instanceof \App\Models\ActividadCandidata) {
        // Lógica para Candidatas (usa mes, dia_inicio, dia_fin)
        $occurrences = $record->ocurrencias->filter(function($occ) use ($month) {
            return $occ->mes == $month;
        });
    } else {
        // Lógica para Actividades normales (usa fecha_inicio, fecha_fin)
        $occurrences = $record->ocurrencias->filter(function($occ) use ($month) {
            return $occ->fecha_inicio && $occ->fecha_inicio->month == $month;
        });
    }
@endphp

<div class="month-cell">
    @foreach($occurrences as $occ)
        @if($record instanceof \App\Models\ActividadCandidata)
            {{-- Render para Candidatas --}}
            <span class="date-highlight {{ $record->seleccionada ? '' : 'grey' }}">
                {{ str_pad($occ->dia_inicio, 2, '0', STR_PAD_LEFT) }}
                @if($occ->dia_fin && $occ->dia_fin !== $occ->dia_inicio)
                    -{{ str_pad($occ->dia_fin, 2, '0', STR_PAD_LEFT) }}
                @endif
            </span>
        @else
            {{-- Render para Actividades normales --}}
            <span class="date-highlight {{ $occ->estado === 'cumplida' ? '' : 'grey' }}">
                {{ $occ->fecha_inicio->format('d') }}
                @if($occ->fecha_fin && $occ->fecha_fin->day !== $occ->fecha_inicio->day)
                    -{{ $occ->fecha_fin->format('d') }}
                @endif
            </span>
        @endif
    @endforeach
</div>