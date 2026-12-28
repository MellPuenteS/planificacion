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
            font-size: 8px;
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
            text-align: left;
        }

        .aprobado .etiqueta {
            font-weight: normal;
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
            padding: 0;
            font-size: 8px;
            line-height: 1.35;
        }

        .lineamiento {
            color: #333;
        }

        .calendario td {
            border: 1px solid #000;
        }

        .dia-cabecera {
            padding: 3px 4px;
            font-size: 7.5px;
            font-weight: bold;
            text-align: center;
            background: #f1f5f9;
            line-height: 1.25;
        }

        .dia-contenido {
            width: 14.2857%;
            height: 58px;
            padding: 3px 4px;
            vertical-align: top;
            font-size: 6.8px;
            line-height: 1.25;
        }

        .entrada {
            margin: 0 0 3px 0;
        }

        .entrada .hora {
            font-weight: bold;
        }

        .firmas td {
            border: none;
            padding-top: 14px;
            vertical-align: top;
            font-size: 8px;
            line-height: 1.4;
        }

        .firma-nombre {
            font-weight: bold;
        }

        .firma-cargo {
            color: #333;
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
                    <span class="etiqueta">Aprobado:</span> {{ $plan->aprobado_por }}
                    @if (filled($plan->aprobado_por_cargo))
                        <br>{{ $plan->aprobado_por_cargo }}
                    @endif
                </td>
                <td class="titulo" colspan="6">
                    {{ $titulo }}
                    @if (filled($plan->entidad))
                        <span class="entidad">{{ $plan->entidad }}</span>
                    @endif
                </td>
            @else
                <td class="titulo" colspan="7">
                    {{ $titulo }}
                    @if (filled($plan->entidad))
                        <span class="entidad">{{ $plan->entidad }}</span>
                    @endif
                </td>
            @endif
        </tr>
    </table>

    <table class="calendario">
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
                                    <span class="lineamiento">(Lineamiento: {{ $tarea['lineamiento'] }})</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    Sin tareas principales registradas.
                @endif
            </td>
        </tr>

        @foreach ($semanas as $semana)
            <tr>
                @foreach ($semana as $dia)
                    <td class="dia-cabecera">
                        @if ($dia['del_mes'])
                            {{ $dia['nombre'] }} {{ $dia['dia'] }}
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                @foreach ($semana as $dia)
                    <td class="dia-contenido">
                        @if ($dia['del_mes'])
                            @foreach ($dia['entradas'] as $entrada)
                                <div class="entrada">
                                    @if (filled($entrada['hora']))
                                        <span class="hora">{{ $entrada['hora'] }}</span>
                                    @endif
                                    {{ $entrada['descripcion'] }}
                                </div>
                            @endforeach
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>

    <table class="firmas">
        <tr>
            <td style="width: 50%;">
                @if (filled($plan->elaborado_por))
                    <span class="firma-nombre">{{ $plan->elaborado_por }}</span>
                    @if (filled($plan->elaborado_por_cargo))
                        <br><span class="firma-cargo">{{ $plan->elaborado_por_cargo }}</span>
                    @endif
                @endif
            </td>
            <td style="width: 50%;">
                @if (filled($plan->aprobado_por))
                    <span class="firma-nombre">{{ $plan->aprobado_por }}</span>
                    @if (filled($plan->aprobado_por_cargo))
                        <br><span class="firma-cargo">{{ $plan->aprobado_por_cargo }}</span>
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
