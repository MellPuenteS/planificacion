{{-- Resumen ejecutivo del Consejo de Dirección (paso de confirmación).
     Usa las clases .consejo-resumen de custom-plan.css para respetar
     el tema claro/oscuro y la paleta del panel. --}}
<div class="consejo-resumen">
    <div class="consejo-resumen__cabecera">
        <h2>Resumen Ejecutivo del Consejo</h2>
        <p>Vista previa de los datos que se guardarán en el acta oficial.</p>
    </div>

    <div class="consejo-resumen__datos">
        <div class="consejo-resumen__dato">
            <span class="consejo-resumen__dato-label">Fecha y Hora</span>
            <span class="consejo-resumen__dato-valor">{{ $fecha }}</span>
        </div>
        <div class="consejo-resumen__dato">
            <span class="consejo-resumen__dato-label">Lugar</span>
            <span class="consejo-resumen__dato-valor">{{ $lugar }}</span>
        </div>
        <div class="consejo-resumen__dato">
            <span class="consejo-resumen__dato-label">Tipo de Sesión</span>
            <span class="consejo-resumen__dato-valor">{{ ucfirst($tipo) }}</span>
        </div>
        <div class="consejo-resumen__dato">
            <span class="consejo-resumen__dato-label">Estado</span>
            <span class="consejo-resumen__dato-valor">{{ ucfirst($estado) }}</span>
        </div>
    </div>

    <div class="consejo-resumen__seccion">
        <div class="consejo-resumen__seccion-cabecera">
            <h3 class="consejo-resumen__titulo">Plan de Temas ({{ $totalTemas }})</h3>
            <span class="consejo-resumen__contador">
                {{ $puntosComunes->count() }} fijos, {{ count($temasManuales) }} manuales
            </span>
        </div>

        <ul class="consejo-resumen__lista">
            @forelse ($puntosComunes as $index => $punto)
                <li class="consejo-resumen__item">
                    <span class="consejo-resumen__numero">{{ $index + 1 }}</span>
                    <div class="consejo-resumen__item-cuerpo">
                        <p class="consejo-resumen__item-titulo">{{ $punto->titulo }}</p>
                        <p class="consejo-resumen__item-meta">Ponente: {{ $punto->ponente_cargo }}</p>
                    </div>
                    <span class="consejo-resumen__etiqueta consejo-resumen__etiqueta--fijo">Fijo</span>
                </li>
            @empty
                @unless (count($temasManuales))
                    <li class="consejo-resumen__vacio">No hay temas registrados.</li>
                @endunless
            @endforelse

            @foreach ($temasManuales as $index => $tema)
                <li class="consejo-resumen__item">
                    <span class="consejo-resumen__numero">{{ $puntosComunes->count() + $index + 1 }}</span>
                    <div class="consejo-resumen__item-cuerpo">
                        <p class="consejo-resumen__item-titulo">{{ $tema['titulo'] }}</p>
                        @if (! empty($tema['area']) && $tema['area'] !== 'N/A')
                            <p class="consejo-resumen__item-meta">Área: {{ $tema['area'] }}</p>
                        @endif
                    </div>
                    <span class="consejo-resumen__etiqueta consejo-resumen__etiqueta--manual">Manual</span>
                </li>
            @endforeach
        </ul>
    </div>

    @if ($acuerdosPermanentes->isNotEmpty())
        <div class="consejo-resumen__seccion">
            <h3 class="consejo-resumen__titulo consejo-resumen__titulo--bloque">Acuerdos Permanentes</h3>
            <ul class="consejo-resumen__lista">
                @foreach ($acuerdosPermanentes as $acuerdo)
                    <li class="consejo-resumen__item">
                        <div class="consejo-resumen__check">✓</div>
                        <div class="consejo-resumen__item-cuerpo">
                            <p class="consejo-resumen__item-titulo">{{ $acuerdo->descripcion }}</p>
                            <p class="consejo-resumen__item-meta">Responsable: {{ $acuerdo->responsable_cargo }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
