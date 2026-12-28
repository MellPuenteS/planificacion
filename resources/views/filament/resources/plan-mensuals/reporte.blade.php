<x-filament-panels::page>
    @php
        $plan = $this->getRecord();
        $esIndividual = $plan instanceof \App\Models\PlanMes && $plan->esIndividual();
        $informe = $plan instanceof \App\Models\PlanMes ? $plan->informeMensual() : [];
        $totales = $plan instanceof \App\Models\PlanMes
            ? $plan->totalesInformeMensual()
            : ['actividades' => 0, 'cumplidas' => 0, 'incumplidas' => 0, 'suspendidas' => 0, 'pospuestas' => 0, 'pendientes_ejecutar' => 0, 'pendientes_reportar' => 0, 'tareas_extraplanes' => 0];
    @endphp

    @if ($plan instanceof \App\Models\PlanMes && $esIndividual)
        <div class="mx-auto w-full max-w-3xl">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h2 class="text-center text-sm font-bold uppercase text-gray-950 dark:text-white">
                    Informe resumen del cumplimiento del plan de trabajo individual
                </h2>
                <p class="mt-2 text-center text-sm font-semibold uppercase text-gray-700 dark:text-gray-300">
                    Para el mes de {{ \App\Models\PlanMes::nombreMes($plan->mes) }} año {{ $plan->anioReportado() }}
                </p>

                <p class="mt-6 text-sm font-semibold text-gray-950 dark:text-white">
                    Cargo:
                    <span class="font-normal">{{ $plan->elaborado_por_cargo ?? '__________________________' }}</span>
                </p>

                <div class="mt-6">
                    <p class="text-sm font-semibold text-gray-950 dark:text-white">
                        a) Breve valoración cualitativa sobre el cumplimiento de las tareas principales del mes.
                    </p>
                    <div class="mt-2 min-h-64 whitespace-pre-line rounded-lg border border-gray-300 p-4 text-sm text-gray-700 dark:border-white/10 dark:text-gray-300">
                        {{ filled($plan->valoracion_cualitativa) ? $plan->valoracion_cualitativa : 'Pendiente de redactar.' }}
                    </div>
                </div>

                <div class="mt-12 flex justify-end">
                    <div class="w-full max-w-sm text-right text-sm">
                        <div class="mt-8 border-t border-gray-400 pt-1 text-xs text-gray-500">
                            Cargo del que presenta el informe
                        </div>
                        @if (filled($plan->elaborado_por_cargo))
                            <div class="font-semibold text-gray-950 dark:text-white">{{ $plan->elaborado_por_cargo }}</div>
                        @endif

                        <div class="mt-8 border-t border-gray-400 pt-1 text-xs text-gray-500">
                            Nombre (s), apellidos del que presenta el informe
                        </div>
                        @if (filled($plan->elaborado_por))
                            <div class="font-semibold text-gray-950 dark:text-white">{{ $plan->elaborado_por }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @elseif ($plan instanceof \App\Models\PlanMes)
        @if (count($informe) === 0)
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center dark:border-white/10 dark:bg-gray-900">
                <p class="text-sm font-medium text-gray-950 dark:text-white">
                    El informe resumen de este plan mensual todavía está vacío.
                </p>
                <p class="mt-1 text-sm text-gray-500">
                    Edite el plan para agregar los capítulos, los grupos y las actividades con sus conteos.
                </p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
                <table class="w-full min-w-[1400px] border-collapse text-left text-xs">
                    <thead class="bg-gray-100 text-[10px] uppercase text-gray-600 dark:bg-white/5 dark:text-gray-300">
                        <tr>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">No</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 dark:border-white/10">Actividades</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">
                                {{ \App\Models\PlanMes::nombreMes($plan->mes) }}
                            </th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Cumplidas</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Incumplidas</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Suspendidas</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Pospuestas</th>
                            <th colspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Pendientes</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">OACE del área del ministerio</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Tareas extraplanes</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Hora</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 dark:border-white/10">Lugar</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 dark:border-white/10">Dirige</th>
                            <th rowspan="2" class="border border-gray-300 px-2 py-2 dark:border-white/10">Participantes</th>
                        </tr>
                        <tr>
                            <th class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Por ejecutar</th>
                            <th class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Por reportar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($informe as $capitulo)
                            <tr class="bg-gray-200 font-semibold uppercase text-gray-800 dark:bg-white/10 dark:text-gray-100">
                                <td colspan="15" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">
                                    {{ $capitulo['numero'] ? $capitulo['numero'].'. ' : '' }}{{ $capitulo['nombre'] }}
                                </td>
                            </tr>

                            @foreach ($capitulo['grupos'] as $grupo)
                                <tr class="bg-gray-100 font-semibold text-gray-800 dark:bg-white/5 dark:text-gray-100">
                                    <td class="border border-gray-300 px-2 py-1 dark:border-white/10"></td>
                                    <td colspan="14" class="border border-gray-300 px-2 py-1 dark:border-white/10">{{ $grupo['nombre'] }}</td>
                                </tr>

                                @foreach ($grupo['actividades'] as $actividad)
                                    <tr class="align-top text-gray-700 dark:text-gray-300">
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['numero'] ?? '—' }}</td>
                                        <td class="border border-gray-300 px-2 py-1 dark:border-white/10">{{ $actividad['descripcion'] }}</td>
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['dias'] ?? '—' }}</td>
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['cumplidas'] }}</td>
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['incumplidas'] }}</td>
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['suspendidas'] }}</td>
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['pospuestas'] }}</td>
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['pendientes_ejecutar'] }}</td>
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['pendientes_reportar'] }}</td>
                                        <td class="border border-gray-300 px-2 py-1 dark:border-white/10">{{ $actividad['oace_area'] ?? '—' }}</td>
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['tareas_extraplanes'] }}</td>
                                        <td class="border border-gray-300 px-2 py-1 text-center dark:border-white/10">{{ $actividad['hora'] ?? '—' }}</td>
                                        <td class="border border-gray-300 px-2 py-1 dark:border-white/10">{{ $actividad['lugar'] ?? '—' }}</td>
                                        <td class="border border-gray-300 px-2 py-1 dark:border-white/10">{{ $actividad['dirige'] ?? '—' }}</td>
                                        <td class="border border-gray-300 px-2 py-1 dark:border-white/10">{{ $actividad['participantes'] ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-gray-200 font-semibold text-gray-800 dark:bg-white/10 dark:text-gray-100">
                            <td colspan="3" class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">Total</td>
                            <td class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">{{ $totales['cumplidas'] }}</td>
                            <td class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">{{ $totales['incumplidas'] }}</td>
                            <td class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">{{ $totales['suspendidas'] }}</td>
                            <td class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">{{ $totales['pospuestas'] }}</td>
                            <td class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">{{ $totales['pendientes_ejecutar'] }}</td>
                            <td class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">{{ $totales['pendientes_reportar'] }}</td>
                            <td class="border border-gray-300 px-2 py-2 dark:border-white/10"></td>
                            <td class="border border-gray-300 px-2 py-2 text-center dark:border-white/10">{{ $totales['tareas_extraplanes'] }}</td>
                            <td colspan="4" class="border border-gray-300 px-2 py-2 dark:border-white/10"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    @endif
</x-filament-panels::page>
