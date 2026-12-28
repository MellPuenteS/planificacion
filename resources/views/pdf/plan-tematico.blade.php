<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Plan Temático Anual - Consejo de Dirección</title>
    <style>
        @page { margin: 0; }
        
        body { 
            font-family: 'Verdana', Arial, sans-serif; 
            font-size: 11px; 
            color: #333; 
            margin: 0;
            padding: 180px 40px 130px 40px; 
        }

        .header-print {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 160px;
            text-align: center;
            background-color: #fff;
            z-index: 100;
            padding-top: 10px;
        }
        
        .header-print .logo-small {
            max-width: 90px;
            height: auto;
            margin-bottom: 5px;
        }
        
        .header-print .empresa-title {
            font-size: 12px;
            font-weight: bold;
            color: #006233;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .header-print .empresa-sub {
            font-size: 9px;
            color: #006233;
            margin: 1px 0;
        }
        
        .header-line {
            border-bottom: 1px solid #ccc;
            margin-top: 5px;
        }

        .footer-print {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 120px;
            text-align: center;
            background-color: #fff;
            z-index: 100;
        }
        
        .footer-line {
            border-top: 1px solid #ccc;
            margin-bottom: 5px;
        }
        
        .footer-print .footer-logo {
            max-width: 120px !important;
            height: auto !important;
            margin-top: 5px;
        }

        .titulo-plan {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            color: #F91E18;
            text-transform: uppercase;
            margin: 0 0 12px 0;
        }

        .seccion-titulo {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 12px 0 6px 0;
            color: #333;
        }

        .fecha-titulo {
            font-size: 11px;
            font-weight: bold;
            margin: 8px 0 3px 0;
        }

        /* 🔑 ESTA ES LA CLAVE PARA QUE LA FECHA Y LA TABLA NO SE SEPAREN */
        .bloque-consejo {
            page-break-inside: avoid; /* Evita que DomPDF corte este bloque por la mitad */
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            page-break-inside: avoid;
        }
        th, td {
            border: 1px solid #000;
            padding: 5px 8px;
            vertical-align: top;
            font-size: 10px;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: left;
        }
        .col-num { width: 30px; text-align: center; }
        .col-ponente { 
            width: 90px; 
            font-size: 9px; /* 🔑 Letra más pequeña para el ponente */
        }
    </style>
</head>
<body>

    <div class="header-print">
        @if(file_exists($logo_path))
            <img src="{{ $logo_path }}" alt="Logo Cupet" class="logo-small">
        @endif
        
        <p class="empresa-title">REFINACIÓN Hermanos Díaz</p>
        <p class="empresa-sub">Refinería de Petróleo "Hermanos Díaz". Grupo de Gestión Empresarial. Dirección General.</p>
        <p class="empresa-sub">Carretera de Mar Verde, km 7 ½. Santiago de Cuba. Cuba</p>
        <p class="empresa-sub">Teléfono: (22) 711353 ext. 1010. E-mail: eferrer@refscu.cupet.cu</p>
        <div class="header-line"></div>
    </div>

    <div class="footer-print">
        <div class="footer-line"></div>
        
        @if(file_exists(public_path('images/img_footer.png')))
            <img src="{{ public_path('images/img_footer.png') }}" alt="Logo Pie" class="footer-logo">
        @else
            <p style="font-size: 9px; color: #666;">Refinería de Petróleo Hermanos Díaz</p>
        @endif
    </div>

    <main>
        <div class="titulo-plan">PLAN TEMÁTICO DEL CONSEJO DE DIRECCIÓN {{ $anio }}</div>

        <div class="seccion-titulo">PUNTOS COMUNES A TODOS LOS CONSEJOS</div>
        <table>
            <thead>
                <tr>
                    <th class="col-num">No</th>
                    <th>Puntos a desarrollar</th>
                    <th class="col-ponente">Ponente</th>
                </tr>
            </thead>
            <tbody>
                @foreach($puntosComunes as $index => $punto)
                    <tr>
                        <td class="col-num">{{ $index + 1 }}</td>
                        <td>{{ $punto->titulo }}</td>
                        <td class="col-ponente">{{ $punto->ponente_cargo }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @php
            $mesesEspanol = [
                'Enero' => 'ENERO', 'Febrero' => 'FEBRERO', 'Marzo' => 'MARZO',
                'Abril' => 'ABRIL', 'Mayo' => 'MAYO', 'Junio' => 'JUNIO',
                'Julio' => 'JULIO', 'Agosto' => 'AGOSTO', 'Septiembre' => 'SEPTIEMBRE',
                'Octubre' => 'OCTUBRE', 'Noviembre' => 'NOVIEMBRE', 'Diciembre' => 'DICIEMBRE'
            ];
            // Instanciamos el normalizador directamente aquí para que no dependa del controlador
            $normalizer = new \App\Services\PlanTematico\PonenteNormalizer();
        @endphp

        @foreach($consejosPorMes as $mes => $consejosDelMes)
            <div class="seccion-titulo">CONSEJOS DE {{ $mesesEspanol[$mes] ?? strtoupper($mes) }} {{ $anio }}</div>

            @foreach($consejosDelMes as $consejo)
                {{-- 🔑 ENVOLVEMOS FECHA Y TABLA EN EL BLOQUE-CONSEJO --}}
                <div class="bloque-consejo">
                    <div class="fecha-titulo">{{ $consejo->fecha_hora->locale('es')->translatedFormat('j \d\e F') }}</div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th class="col-num">No.</th>
                                <th>Tema</th>
                                <th class="col-ponente">Ponente</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $temasEspecificos = $consejo->planTemas->where('orden', '>', 4)->sortBy('orden')->values();
                            @endphp
                            
                            @forelse($temasEspecificos as $index => $tema)
                                @if(!empty(trim($tema->titulo)))
                                    <tr>
                                        <td class="col-num">{{ $index + 5 }}</td>
                                        <td>{{ $tema->titulo }}</td>
                                        <td class="col-ponente">
                                            @php
                                                // 1. Intentar por la relación (si el ID existe)
                                                $nombrePonente = $tema->cargo?->name;
                                                
                                                // 2. Si falla, usar el texto guardado y normalizarlo
                                                if (!$nombrePonente && !empty($tema->ponente_texto)) {
                                                    [$cargoId, $nombreNormalizado] = $normalizer->resolver($tema->ponente_texto);
                                                    $nombrePonente = $nombreNormalizado ?? $tema->ponente_texto;
                                                }
                                                
                                                // 3. Fallback final: usar el texto original o 'N/A'
                                                $nombrePonente = $nombrePonente ?? $tema->ponente_texto ?? 'N/A';
                                            @endphp
                                            {{ $nombrePonente }}
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="3" style="text-align: center; color: #999;">Sin temas específicos</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        @endforeach
    </main>

</body>
</html>