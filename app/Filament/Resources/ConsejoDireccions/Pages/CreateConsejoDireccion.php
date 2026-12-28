<?php

namespace App\Filament\Resources\ConsejoDireccions\Pages;

use App\Filament\Resources\ConsejoDireccions\ConsejoDireccionResource;
use App\Models\PlanTema;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;

class CreateConsejoDireccion extends CreateRecord
{
    protected static string $resource = ConsejoDireccionResource::class;

    protected function afterCreate(): void
    {
        $sessionKey = 'temas_temporales_' . auth()->id();
        $temasTemporales = session()->get($sessionKey, []);

        if (empty($temasTemporales)) {
            return;
        }

        DB::transaction(function () use ($temasTemporales): void {
            foreach ($temasTemporales as $index => $tema) {
                PlanTema::create([
                    'consejo_direccion_id' => $this->record->id,
                    'titulo' => $tema['titulo'],
                    'area_id' => $tema['area_id'] ?? $this->record->area_id,  // ← hereda área del consejo
                    'cargo_id' => $tema['cargo_id'] ?? null,
                    'categoria' => $tema['categoria'] ?? 'general',
                    'orden' => $tema['orden'] ?? ($index + 1),
                ]);
            }
        });

        session()->forget($sessionKey);
    }
}