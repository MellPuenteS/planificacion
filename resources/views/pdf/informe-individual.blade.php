<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe resumen del cumplimiento</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 26px 34px;
            font-family: "DejaVu Sans", sans-serif;
            color: #111;
            font-size: 10px;
        }

        h1 {
            margin: 0;
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            line-height: 1.4;
        }

        .para {
            margin: 4px 0 26px 0;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
        }

        .cargo {
            margin: 0 0 26px 0;
            font-size: 11px;
            font-weight: bold;
        }

        .cargo .linea {
            display: inline-block;
            min-width: 260px;
            border-bottom: 1px solid #111;
        }

        h2 {
            margin: 0 0 6px 0;
            font-size: 10.5px;
            font-weight: bold;
        }

        .valoracion {
            min-height: 300px;
            padding: 8px 10px;
            border: 1px solid #111;
            font-size: 10px;
            line-height: 1.5;
            white-space: pre-line;
        }

        .firmas {
            width: 100%;
            margin-top: 60px;
        }

        .firmas td {
            text-align: right;
            font-size: 10px;
            line-height: 1.6;
        }

        .firma-linea {
            margin: 34px 0 2px auto;
            width: 280px;
            border-top: 1px solid #111;
        }

        .firma-etiqueta {
            font-size: 9.5px;
        }

        .firma-valor {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h1>Informe resumen del cumplimiento del plan de trabajo individual</h1>
    <p class="para">Para el mes de {{ $mes }} año {{ $anio }}</p>

    <p class="cargo">
        Cargo:
        @if (filled($plan->elaborado_por_cargo))
            {{ $plan->elaborado_por_cargo }}
        @else
            <span class="linea">&nbsp;</span>
        @endif
    </p>

    <h2>a) Breve valoración cualitativa sobre el cumplimiento de las tareas principales del mes.</h2>
    <div class="valoracion">{{ filled($plan->valoracion_cualitativa) ? $plan->valoracion_cualitativa : '' }}</div>

    <table class="firmas">
        <tr>
            <td>
                <div class="firma-linea"></div>
                <div class="firma-etiqueta">Cargo del que presenta el informe</div>
                @if (filled($plan->elaborado_por_cargo))
                    <div class="firma-valor">{{ $plan->elaborado_por_cargo }}</div>
                @endif

                <div class="firma-linea"></div>
                <div class="firma-etiqueta">Nombre (s), apellidos del que presenta el informe</div>
                @if (filled($plan->elaborado_por))
                    <div class="firma-valor">{{ $plan->elaborado_por }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
