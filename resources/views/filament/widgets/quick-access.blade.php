<x-filament-widgets::widget>
    <x-filament::section
        heading="Accesos directos"
        description="Entra directamente a las secciones que usas con más frecuencia."
    >
        @if (count($items) === 0)
            <p class="dash-accesos__vacio">No tienes secciones disponibles con tu rol actual.</p>
        @else
            <div class="dash-accesos">
                @foreach ($items as $item)
                    <a
                        href="{{ $item['url'] }}"
                        class="dash-acceso"
                        style="--dash-accent: {{ $item['color'] }}"
                    >
                        <span class="dash-acceso__icon">
                            <x-filament::icon :icon="$item['icon']" />
                        </span>

                        <span class="dash-acceso__text">
                            <span class="dash-acceso__title">{{ $item['label'] }}</span>
                            <span class="dash-acceso__desc">{{ $item['description'] }}</span>
                        </span>

                        <x-filament::icon icon="heroicon-m-arrow-right" class="dash-acceso__arrow" />
                    </a>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
