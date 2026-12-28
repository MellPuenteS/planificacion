<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe resumen del cumplimiento</title>
    <style>
        * {
            box-sizing: border-box;
        }

        @page {
            margin: 24px 22px 30px 22px;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "DejaVu Sans", sans-serif;
            color: #111;
            font-size: 7px;
        }

        h1 {
            margin: 0;
            font-size: 11px;
            text-align: center;
            text-transform: uppercase;
        }

        .subtitulo {
            margin: 3px 0 10px 0;
            font-size: 8px;
            text-align: center;
        }

        .entidad {
            margin: 0 0 8px 0;
            font-size: 8px;
            text-align: center;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .informe th,
        .informe td {
            border: 1px solid #000;
            padding: 2px 3px;
            vertical-align: top;
        }

        .informe thead th {
            background: #e8edf3;
            font-size: 6.5px;
            text-align: center;
            vertical-align: middle;
            line-height: 1.2;
        }

        .informe td {
            font-size: 6.5px;
            line-height: 1.25;
        }

        .capitulo td {
            background: #c9d6e4;
            font-size: 7.5px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            padding: 3px;
        }

        .grupo td {
            background: #eef2f6;
            font-weight: bold;
        }

        .centrado {
            text-align: center;
        }

        .total td {
            background: #e8edf3;
            font-weight: bold;
            font-size: 7px;
        }

        .vacio {
            padding: 18px 8px;
            border: 1px solid #000;
            text-align: center;
            font-size: 8px;
            color: #555;
        }
    </style>
</head>
<body>
    <h1>Informe resumen del cumplimiento del plan de trabajo mensual</h1>
    <div class="subtitulo">Para el mes de {{ $mes }} año {{ $anio }}</div>

    @if (filled($plan->planTrabajo?->area?->name ?? $plan->entidad))
        <div class="entidad">{{ $plan->planTrabajo?->area?->name ?? $plan->entidad }}</div>
    @endif

    @if (count($informe) === 0)
        <div class="vacio">El informe aún no tiene capítulos ni actividades registradas.</div>
    @else
        <table class="informe">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 4%;">No</th>
                    <th rowspan="2" style="width: 22%;">ACTIVIDADES</th>
                    <th rowspan="2" style="width: 5%;">{{ $mes }}</th>
                    <th rowspan="2" style="width: 5%;">Cumplidas</th>
                    <th rowspan="2" style="width: 5%;">Incumplidas</th>
                    <th rowspan="2" style="width: 5%;">Suspendidas</th>
                    <th rowspan="2" style="width: 5%;">Pospuestas</th>
                    <th colspan="2" style="width: 10%;">Pendientes</th>
                    <th rowspan="2" style="width: 8%;">OACE del área del ministerio</th>
                    <th rowspan="2" style="width: 5%;">Tareas extraplanes</th>
                    <th rowspan="2" style="width: 5%;">Hora</th>
                    <th rowspan="2" style="width: 7%;">Lugar</th>
                    <th rowspan="2" style="width: 6%;">Dirige</th>
                    <th rowspan="2" style="width: 8%;">Participantes</th>
                </tr>
                <tr>
                    <th style="width: 5%;">Por ejecutar</th>
                    <th style="width: 5%;">Por reportar</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($informe as $capitulo)
                    <tr class="capitulo">
                        <td colspan="15">
                            {{ $capitulo['numero'] ? $capitulo['numero'].'. ' : '' }}{{ $capitulo['nombre'] }}
                        </td>
                    </tr>

                    @foreach ($capitulo['grupos'] as $grupo)
                        <tr class="grupo">
                            <td></td>
                            <td colspan="14">{{ $grupo['nombre'] }}</td>
                        </tr>

                        @foreach ($grupo['actividades'] as $actividad)
                            <tr>
                                <td class="centrado">{{ $actividad['numero'] ?? '—' }}</td>
                                <td>{{ $actividad['descripcion'] }}</td>
                                <td class="centrado">{{ $actividad['dias'] ?? '—' }}</td>
                                <td class="centrado">{{ $actividad['cumplidas'] }}</td>
                                <td class="centrado">{{ $actividad['incumplidas'] }}</td>
                                <td class="centrado">{{ $actividad['suspendidas'] }}</td>
                                <td class="centrado">{{ $actividad['pospuestas'] }}</td>
                                <td class="centrado">{{ $actividad['pendientes_ejecutar'] }}</td>
                                <td class="centrado">{{ $actividad['pendientes_reportar'] }}</td>
                                <td>{{ $actividad['oace_area'] ?? '—' }}</td>
                                <td class="centrado">{{ $actividad['tareas_extraplanes'] }}</td>
                                <td class="centrado">{{ $actividad['hora'] ?? '—' }}</td>
                                <td>{{ $actividad['lugar'] ?? '—' }}</td>
                                <td>{{ $actividad['dirige'] ?? '—' }}</td>
                                <td>{{ $actividad['participantes'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach

                <tr class="total">
                    <td colspan="3" class="centrado">Total</td>
                    <td class="centrado">{{ $totales['cumplidas'] }}</td>
                    <td class="centrado">{{ $totales['incumplidas'] }}</td>
                    <td class="centrado">{{ $totales['suspendidas'] }}</td>
                    <td class="centrado">{{ $totales['pospuestas'] }}</td>
                    <td class="centrado">{{ $totales['pendientes_ejecutar'] }}</td>
                    <td class="centrado">{{ $totales['pendientes_reportar'] }}</td>
                    <td></td>
                    <td class="centrado">{{ $totales['tareas_extraplanes'] }}</td>
                    <td colspan="4"></td>
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>
