<?php

namespace Database\Seeders;

use App\Models\Chumano\EscalaSalarial;
use Illuminate\Database\Seeder;

class EscalaSalarialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII',
            'XIII', 'XIV', 'XV', 'XVI', 'XVII', 'XVIII', 'XIX', 'XX', 'XXII',
            'XXIII', 'XXIV', 'XXV',
        ] as $grupo) {
            EscalaSalarial::query()->firstOrCreate(
                ['grupo' => $grupo],
                ['name' => "Grupo {$grupo}"],
            );
        }
    }
}
