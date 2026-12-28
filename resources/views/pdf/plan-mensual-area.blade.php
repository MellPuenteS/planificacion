<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "DejaVu Sans", sans-serif;
            color: #111;
            font-size: 8.5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .cabecera td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: middle;
        }

        .aprobado {
            width: 27%;
            font-size: 8px;
            line-height: 1.35;
        }

        .titulo {
            width: 73%;
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            line-height: 1.3;
        }

        .entidad {
            display: block;
            margin-top: 2px;
            font-size: 8px;
            font-weight: normal;
        }

        .seccion {
            border: 1px solid #000;
            padding: 4px 6px;
            font-size: 8px;
            font-weight: bold;
            text-align: left;
            background: #f1f5f9;
        }

        .tareas {
            border: 1px solid #000;
            padding: 5px 8px 6px 8px;
            vertical-align: top;
        }

        .tareas ol {
            margin: 0;
            padding-left: 16px;
        }

        .tareas li {
            margin: 0 0 2px 0;
            font-size: 8px;
            line-height: 1.35;
        }

        .actividades th,
        .actividades td {
            border: 1px solid #000;
            padding: 3px 4px;
            vertical-align: top;
        }

        .actividades th {
            background: #f1f5f9;
            font-size: 7.5px;
            text-align: center;
        }

        .actividades td {
            font-size: 7.2px;
            line-height: 1.3;
        }

        .centrado {
            text-align: center;
        }

        .firmas td {
            border: none;
            padding-top: 24px;
            vertical-align: top;
            font-size: 8px;
            line-height: 1.4;
        }

        .firma-nombre {
            font-weight: bold;
        }

        .pie {
            margin-top: 8px;
            font-size: 6.5px;
            color: #555;
            text-align: right;
        }
    </style>
</head>
<body>
    <table class="cabecera">
        <tr>
            @if (filled($plan->aprobado_por))
                <td class="aprobado">
                    Aprobado: {{ $plan->aprobado_por }}
                    @if (filled($plan->aprobado_por_cargo))
                        <br>{{ $plan->aprobado_por_cargo }}
                    @endif
                </td>
                <td class="titulo" colspan="6">
                    {{ $titulo }}
                    @if (filled($plan->planTrabajo?->area?->name ?? $plan->entidad))
                        <span class="entidad">{{ $plan->planTrabajo?->area?->name ?? $plan->entidad }}</span>
                    @endif
                </td>
            @else
                <td class="titulo" colspan="7">
                    {{ $titulo }}
                    @if (filled($plan->planTrabajo?->area?->name ?? $plan->entidad))
                        <span class="entidad">{{ $plan->planTrabajo?->area?->name ?? $plan->entidad }}</span>
                    @endif
                </td>
            @endif
        </tr>
    </table>

    <table class="actividades">
        <tr>
            <td class="seccion" colspan="7">TAREAS PRINCIPALES</td>
        </tr>
        <tr>
            <td class="tareas" colspan="7">
                @if (count($tareas) > 0)
                    <ol>
                        @foreach ($tareas as $tarea)
                            <li>
                                {{ $tarea['descripcion'] }}
                                @if (filled($tarea['lineamiento']))
                                    (Lineamiento: {{ $tarea['lineamiento'] }})
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    Sin tareas principales registradas.
                @endif
            </td>
        </tr>

        <tr>
            <td class="seccion" colspan="7">ACTIVIDADES DEL MES</td>
        </tr>
        <tr>
            <th style="width: 9%;">Fecha</th>
            <th style="width: 8%;">Hora</th>
            <th style="width: 39%;">Actividad</th>
            <th style="width: 16%;">Lugar</th>
            <th style="width: 12%;">Dirige</th>
            <th style="width: 10%;">Participantes</th>
            <th style="width: 6%;">Estado</th>
        </tr>
        <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="centrado">{{ $item['fecha'] }}</td>
                    <td class="centrado">{{ $item['hora'] ?? '—' }}</td>
                    <td>{{ $item['descripcion'] }}</td>
                    <td>{{ $item['lugar'] ?? '—' }}</td>
                    <td>{{ $item['dirige'] ?? '—' }}</td>
                    <td>{{ $item['participantes'] ?? '—' }}</td>
                    <td class="centrado">{{ $item['estado'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="centrado">Sin actividades registradas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="firmas">
        <tr>
            <td style="width: 50%;">
                @if (filled($plan->elaborado_por))
                    <span class="firma-nombre">{{ $plan->elaborado_por }}</span>
                    @if (filled($plan->elaborado_por_cargo))
                        <br>{{ $plan->elaborado_por_cargo }}
                    @endif
                @endif
            </td>
            <td style="width: 50%;">
                @if (filled($plan->aprobado_por))
                    <span class="firma-nombre">{{ $plan->aprobado_por }}</span>
                    @if (filled($plan->aprobado_por_cargo))
                        <br>{{ $plan->aprobado_por_cargo }}
                    @endif
                @endif
            </td>
        </tr>
    </table>

    <div class="pie">
        {{ $plan->etiquetaTipo() }} · {{ \App\Models\PlanMes::nombreMes($plan->mes) }} de {{ $plan->planTrabajo?->anio }}
    </div>
</body>
</html>
