<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Orden del Día - Consejo de Dirección</title>
    <style>
        @page { margin: 30px 40px; }
        body { font-family: 'Verdana', Arial, sans-serif; font-size: 11px; color: #333; }
        
        .header { text-align: center; margin-bottom: 20px; }
        .logo { max-width: 140px; height: auto; margin-bottom: 8px; }
        .header p { margin: 2px 0; font-size: 10px; color: #006233; }
        .header .empresa { font-weight: bold; font-size: 12px; text-transform: uppercase; }
        
        .titulo-doc { text-align: center; font-size: 16px; font-weight: bold; margin: 20px 0; text-transform: uppercase; color: #F91E18; }
        
        .datos { margin-bottom: 20px; font-size: 11px; }
        .datos p { margin: 4px 0; }
        .datos strong { display: inline-block; width: 80px; color: #006233; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #000; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background-color: #f2f2f2; color: #000; font-weight: bold; text-align: center; }
        .col-num { width: 40px; text-align: center; }
        .col-ponente { width: 180px; }
        
        /* Estilos de Acuerdos */
        .acuerdos-section { margin-top: 25px; }
        .acuerdos-section h3 { 
            font-size: 12px; font-weight: bold; margin-bottom: 8px; 
            border-bottom: 1px solid #000; padding-bottom: 4px; 
            text-transform: uppercase;
        }
        .acuerdo-item { margin-bottom: 10px; }
        .acuerdo-item p { margin: 0; }
        .acuerdo-item .desc { font-weight: bold; }
        .acuerdo-item .resp { font-size: 10px; color: #555; margin-top: 2px; }
    </style>
</head>
<body>

    {{-- 1. CABECERA --}}
    <div class="header">
        @if(file_exists($logo_path))
            <img src="{{ $logo_path }}" alt="Logo Cupet" class="logo">
        @endif
        <p class="empresa">Refinería de Petróleo Hermanos Díaz. Dirección General.</p>
        <p>Carretera Mar Verde km 7 1/2, Santiago de Cuba, Santiago, Cuba</p>
        <p>Teléfono: (22) 711353 ext. 1010. E-mail: eferrer@refscu.cupet.cu</p>
    </div>

    {{-- 2. TÍTULO Y DATOS --}}
    <div class="titulo-doc">Orden del Día</div>
    <div class="datos" style="display: flex;">
        <p><strong>Fecha:</strong> {{ $fecha }}</p>
        <p><strong>Hora:</strong> {{ $hora }}</p>
        <p><strong>Lugar:</strong> {{ $consejo->lugar }}</p>
    </div>

    {{-- 3. TABLA DE TEMAS --}}
    <table>
        <thead>
            <tr>
                <th class="col-num">No</th>
                <th>Tema</th>
                <th class="col-ponente">Ponente</th>
            </tr>
        </thead>
        <tbody>
            @foreach($temas as $index => $tema)
                <tr>
                    <td class="col-num">{{ $index + 1 }}</td>
                    <td>{{ $tema->titulo }}</td>
                    <td>{{ $tema->cargo?->name ?? 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- 4. ACUERDOS PERMANENTES --}}
    @if($acuerdosPermanentes->isNotEmpty())
        <div class="acuerdos-section">
            <h3>Acuerdos Permanentes</h3>
            @foreach($acuerdosPermanentes as $acuerdo)
                <div class="acuerdo-item">
                    <p class="desc">Acuerdo Permanente: {{ $acuerdo->descripcion }}</p>
                    <p class="resp">Responsable: {{ $acuerdo->responsable?->name ?? 'N/A' }}</p>
                </div>
            @endforeach
        </div>
    @endif

    {{-- 5. ACUERDOS PENDIENTES / NUEVOS --}}
    @if($acuerdosPendientes->isNotEmpty())
        <div class="acuerdos-section">
            <h3>Acuerdos Pendientes</h3>
            @foreach($acuerdosPendientes as $acuerdo)
                <div class="acuerdo-item">
                    <p class="desc">{{ $acuerdo->descripcion }}</p>
                    <p class="resp">Responsable: {{ $acuerdo->responsable?->name ?? 'N/A' }}</p>
                </div>
            @endforeach
        </div>
    @endif

</body>
</html>