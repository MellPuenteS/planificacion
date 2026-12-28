<?php

namespace App\Filament\Pages;

use App\Models\ConsejoDireccion;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class ConsejoDireccionPage extends Page
{
    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-users';
    protected static UnitEnum|string|null $navigationGroup = 'Consejo de dirección';
    protected static ?string $navigationLabel = 'Consejo de Dirección (Custom)';
    protected static ?string $title = 'Consejo de Dirección';
    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.consejo-direccion-custom';

    /**
     * El consejo que se está mostrando.
     * Se asigna en mount() a partir del ID de la URL.
     */
    public ?ConsejoDireccion $record = null;

    /**
     * Ruta con parámetro: /admin/consejo-direccion-page/{record}
     * Si no viene ID, muestra el consejo más reciente (o null).
     */
    public function mount(?int $record = null): void
    {
        if ($record) {
            $this->record = ConsejoDireccion::with(['planTemas.area', 'acuerdos'])
                ->findOrFail($record);
        } else {
            // Fallback: mostrar el consejo más reciente
            $this->record = ConsejoDireccion::with(['planTemas.area', 'acuerdos'])
                ->latest('fecha_hora')
                ->first();
        }
    }

    /**
     * Título dinámico según el consejo cargado.
     */
    public function getTitle(): string
    {
        if ($this->record) {
            return 'Consejo del ' . $this->record->fecha_hora->translatedFormat('d \d\e F \d\e Y');
        }

        return 'Consejo de Dirección';
    }
    protected static bool $shouldRegisterNavigation = false;
}