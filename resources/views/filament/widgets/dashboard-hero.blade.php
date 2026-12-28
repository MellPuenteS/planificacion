<x-filament-widgets::widget>
    <section class="dash-hero">
        <div class="dash-hero__content">
            <div class="dash-hero__text">
                <p class="dash-hero__eyebrow">{{ $fecha }}</p>
                <h1 class="dash-hero__title">{{ $saludo }}, {{ $nombre }}</h1>
                <p class="dash-hero__subtitle">
                    Este es el pulso de la planificación. Revisa tus indicadores del mes y entra
                    directamente a la sección que necesitas.
                </p>
            </div>

            @if (count($acciones) > 0)
                <nav class="dash-hero__actions" aria-label="Acciones rápidas">
                    @foreach ($acciones as $accion)
                        <a href="{{ $accion['url'] }}" class="dash-hero__action">
                            <x-filament::icon :icon="$accion['icon']" />
                            <span>{{ $accion['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
    </section>
</x-filament-widgets::widget>
