<?php

namespace App\Filament\Resources\ConsejoDireccions\Pages;

use App\Filament\Resources\ConsejoDireccions\ConsejoDireccionResource;
use App\Models\PlanTema;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditConsejoDireccion extends EditRecord
{
    protected static string $resource = ConsejoDireccionResource::class;

    // 🔑 getHeaderActions() eliminado (el botón se movió a ViewConsejoDireccion)

    protected function afterSave(): void
    {
        $sessionKey = 'temas_temporales_' . auth()->id();
        $temasTemporales = session()->get($sessionKey, []);

        if (empty($temasTemporales)) {
            return;
        }

        DB::transaction(function () use ($temasTemporales): void {
            $ordenBase = (int) PlanTema::where('consejo_direccion_id', $this->record->id)->max('orden');

            foreach ($temasTemporales as $index => $tema) {
                PlanTema::create([
                    'consejo_direccion_id' => $this->record->id,
                    'titulo' => $tema['titulo'],
                    'area_id' => $tema['area_id'] ?? $this->record->area_id,
                    'cargo_id' => $tema['cargo_id'] ?? null,
                    'categoria' => $tema['categoria'] ?? 'general',
                    'orden' => $ordenBase + $index + 1,
                ]);
            }
        });

        session()->forget($sessionKey);
    }
}