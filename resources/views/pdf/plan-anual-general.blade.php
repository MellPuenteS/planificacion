<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Plan Anual RHD {{ $plan->anio }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 11mm 9mm 15mm 9mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #111;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7.5px;
        }

        .title {
            margin-bottom: 7px;
            text-align: center;
        }

        .title h1 {
            margin: 0;
            font-size: 15px;
            letter-spacing: .4px;
            text-transform: uppercase;
        }

        .title .meta {
            margin-top: 2px;
            color: #444;
            font-size: 7.5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        th,
        td {
            border: .6px solid #222;
            padding: 1.4px 1.5px;
            vertical-align: middle;
        }

        th {
            background: #e9e9e9;
            font-size: 7px;
            text-align: center;
        }

        th.activity-head,
        td.activity {
            text-align: left;
        }

        .month-head {
            width: 2.6%;
        }

        .month {
            font-size: 6.2px;
            line-height: 1.1;
            text-align: center;
            white-space: nowrap;
        }

        .num {
            text-align: center;
        }

        .hora {
            font-size: 6.2px;
            text-align: center;
        }

        .chapter td {
            background: #d9f2d9;
            border-top: 2px solid #5f8f5f;
            border-bottom: 2px solid #5f8f5f;
            color: #1e4620;
            font-size: 9px;
            font-weight: bold;
            padding: 4px 5px;
            text-transform: uppercase;
        }

        .group td {
            background: #e4e4e4;
            font-size: 8px;
            font-weight: bold;
            padding-left: 6px;
        }

        .activity-row .activity {
            padding-left: 10px;
        }

        .subactivity-row .activity {
            padding-left: 20px;
            color: #333;
            font-size: 7px;
        }

        .direccion,
        .lugar,
        .participantes {
            font-size: 6.4px;
        }

        .legend {
            margin-top: 4px;
            color: #555;
            font-size: 6.3px;
            text-align: right;
        }

        .confidential {
            margin: 0 0 7px;
            padding: 3px 6px;
            border: 1px solid #a33;
            background: #fbeaea;
            color: #7a1b1b;
            font-size: 7px;
            font-weight: bold;
            letter-spacing: .6px;
            text-align: center;
            text-transform: uppercase;
        }

        .section-title {
            margin: 10px 0 5px;
            padding: 4px 6px;
            border-left: 4px solid #4b6b4b;
            background: #eef4ee;
            color: #1e4620;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .objectives-table {
            margin-bottom: 4px;
        }

        .objectives-table th,
        .objectives-table td {
            font-size: 7.2px;
            padding: 2.2px 3px;
        }

        .objectives-table td.objective {
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="title">
        <h1>Plan Anual RHD {{ $plan->anio }}</h1>
        <div class="meta">
            @if ($plan->usuario?->name)
                Creado por: {{ $plan->usuario->name }} ·
            @endif
            Generado el {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    <div class="confidential">
        Documento confidencial · Uso interno · No reproducir ni distribuir
    </div>

    @if (count($objetivos ?? []) > 0)
        <div class="section-title">Objetivos</div>
        <table class="objectives-table">
            <colgroup>
                <col style="width: 4%">
                <col style="width: 40%">
                <col style="width: 18%">
                <col style="width: 22%">
                <col style="width: 8%">
                <col style="width: 8%">
            </colgroup>
            <thead>
                <tr>
                    <th>No.</th>
                    <th class="activity-head">Objetivo</th>
                    <th>Lineamiento</th>
                    <th>Indicador</th>
                    <th>UM</th>
                    <th>Meta</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($objetivos as $objetivo)
                    @php
                        $indicadores = $objetivo['indicadores'];

                        if ($indicadores === []) {
                            $indicadores = [['indicador' => null, 'um' => null, 'meta' => null]];
                        }
                    @endphp
                    @foreach ($indicadores as $indicador)
                        <tr>
                            @if ($loop->first)
                                <td class="num" rowspan="{{ count($indicadores) }}">{{ $objetivo['numero'] }}</td>
                                <td class="objective" rowspan="{{ count($indicadores) }}">{{ $objetivo['descripcion'] }}</td>
                                <td rowspan="{{ count($indicadores) }}">{{ $objetivo['lineamiento'] }}</td>
                            @endif
                            <td>{{ $indicador['indicador'] }}</td>
                            <td>{{ $indicador['um'] }}</td>
                            <td>{{ $indicador['meta'] }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif

    @if (count($tareas ?? []) > 0)
        <div class="section-title">Tareas</div>
        <table class="objectives-table">
            <colgroup>
                <col style="width: 4%">
                <col style="width: 66%">
                <col style="width: 30%">
            </colgroup>
            <thead>
                <tr>
                    <th>No.</th>
                    <th class="activity-head">Tarea</th>
                    <th>Lineamiento</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tareas as $tarea)
                    <tr>
                        <td class="num">{{ $tarea['numero'] }}</td>
                        <td class="objective">{{ $tarea['descripcion'] }}</td>
                        <td>{{ $tarea['lineamiento'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (count($rows) > 0)
        <div class="section-title">Actividades</div>

        <table>
        <colgroup>
            <col style="width: 2.3%">
            <col style="width: 30.7%">
            @foreach ($monthLabels as $label)
                <col style="width: 2.6%">
            @endforeach
            <col style="width: 6.5%">
            <col style="width: 11%">
            <col style="width: 9%">
            <col style="width: 9.3%">
        </colgroup>
        <thead>
            <tr>
                <th>No.</th>
                <th class="activity-head">Actividades</th>
                @foreach ($monthLabels as $label)
                    <th class="month-head">{{ $label }}</th>
                @endforeach
                <th>Hora</th>
                <th>Lugar</th>
                <th>Dirige</th>
                <th>Participantes</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                @if ($row['nivel'] === 'capitulo')
                    <tr class="chapter">
                        <td colspan="{{ 6 + count($monthLabels) }}">{{ $row['descripcion'] }}</td>
                    </tr>
                @elseif ($row['nivel'] === 'grupo')
                    <tr class="group">
                        <td colspan="{{ 6 + count($monthLabels) }}">
                            {{ $row['descripcion'] }}
                            @if (filled($row['distintivo'] ?? null))
                                — {{ $row['distintivo'] }}
                            @endif
                        </td>
                    </tr>
                @else
                    <tr class="{{ $row['nivel'] === 'subactividad' ? 'subactivity-row' : 'activity-row' }}">
                        <td class="num">{{ $row['numero'] }}</td>
                        <td class="activity">{{ $row['descripcion'] }}</td>
                        @foreach ($row['months'] as $dates)
                            <td class="month">@foreach ($dates as $date){{ $date }}@if (! $loop->last)<br>@endif @endforeach</td>
                        @endforeach
                        <td class="hora">{{ $row['hora'] }}</td>
                        <td class="lugar">{{ $row['lugar'] }}</td>
                        <td class="direccion">{{ $row['dirige'] }}</td>
                        <td class="participantes">{{ $row['participantes'] }}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
        </table>

        <div class="legend">
            Solo el día del mes en la columna correspondiente ·
            E: enero, F: febrero, M: marzo, A: abril, M: mayo, J: junio, J: julio,
            A: agosto, S: septiembre, O: octubre, N: noviembre, D: diciembre
        </div>
    @endif
</body>
</html>
