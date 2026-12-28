<div class="space-y-6 text-sm">
    @if ($document->guardar_solo_coincidencias || $document->archivo_eliminado_en !== null)
        <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-100">
            <p class="font-semibold">Documento tratado como confidencial</p>
            <ul class="mt-1 list-disc space-y-1 pl-5">
                @if ($document->guardar_solo_coincidencias)
                    <li>Solo se conservaron las actividades que coinciden con el filtro y sus capítulos/grupos contenedores.</li>
                @endif
                @if ($document->filas_leidas !== null || $document->filas_guardadas !== null)
                    <li>
                        Se leyeron {{ $document->filas_leidas ?? '—' }} filas y se guardaron
                        {{ $document->filas_guardadas ?? '—' }}.
                    </li>
                @endif
                @if ($document->archivo_eliminado_en !== null)
                    <li>El archivo original se eliminó del servidor el {{ $document->archivo_eliminado_en->format('d/m/Y H:i') }}.</li>
                @endif
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        @foreach ([
            'Encabezados' => $report['counts']['chapters'] + $report['counts']['groups'],
            'Capítulos' => $report['counts']['chapters'],
            'Grupos' => $report['counts']['groups'],
            'Actividades' => $report['counts']['activities'],
            'Sin número' => $report['counts']['unnumbered_activities'],
            'Ocurrencias' => $report['counts']['occurrences'],
            'Filas con avisos' => $report['counts']['rows_with_warnings'],
            'Niveles a confirmar' => $report['counts']['ambiguous_levels'],
        ] as $label => $value)
            <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                <div class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $label }}</div>
                <div class="text-2xl font-semibold">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div>
        <h3 class="mb-2 font-semibold">Filas dudosas o ambiguas</h3>

        @if ($report['warnings'] === [])
            <p class="text-gray-500 dark:text-gray-400">No se detectaron avisos de importación.</p>
        @else
            <div class="max-h-80 overflow-y-auto rounded-lg border border-gray-200 dark:border-white/10">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-white/5 dark:text-gray-400">
                        <tr>
                            <th class="px-3 py-2">Fila</th>
                            <th class="px-3 py-2">No.</th>
                            <th class="px-3 py-2">Actividad</th>
                            <th class="px-3 py-2">Avisos</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($report['warnings'] as $warning)
                            <tr>
                                <td class="px-3 py-2 align-top">{{ $warning['fila'] ?? '—' }}</td>
                                <td class="px-3 py-2 align-top">{{ $warning['numero'] ?? '—' }}</td>
                                <td class="px-3 py-2 align-top">{{ $warning['actividad'] }}</td>
                                <td class="px-3 py-2 align-top">
                                    <ul class="list-disc space-y-1 pl-4">
                                        @foreach ($warning['alertas'] as $alert)
                                            <li>{{ $alert }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($report['ambiguous'] !== [])
        <div>
            <h3 class="mb-2 font-semibold">Niveles a confirmar</h3>
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($report['ambiguous'] as $item)
                    <li>
                        Fila {{ $item['fila'] ?? '—' }} · {{ $item['numero'] ?? '—' }} · {{ $item['actividad'] }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
