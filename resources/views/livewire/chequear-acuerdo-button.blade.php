<div>
    {{ $this->chequearAction }}

    <x-filament::button
        wire:click="mountAction('chequear')"
        size="sm"
        color="success"
        style="padding: 6px 12px; font-size: 12px; white-space: nowrap;"
    >
        Chequear
    </x-filament::button>
</div>