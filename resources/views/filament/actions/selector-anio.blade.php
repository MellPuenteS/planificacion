<div class="flex items-center gap-2 px-3 py-2">
    <label for="selector-anio" class="text-sm font-medium text-gray-700 dark:text-gray-300">
        Año:
    </label>
    <select
        id="selector-anio"
        wire:model.live="anioSeleccionado"
        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white sm:text-sm"
    >
        @foreach($this->getAniosProperty() as $anio)
            <option value="{{ $anio }}" @selected($anio == $this->anioSeleccionado)>
                {{ $anio }}
            </option>
        @endforeach
    </select>
</div>