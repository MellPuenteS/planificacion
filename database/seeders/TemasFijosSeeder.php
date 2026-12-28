<?php

namespace Database\Seeders;

use App\Models\PlantillaConsejoPunto;
use Illuminate\Database\Seeder;

class TemasFijosSeeder extends Seeder
{
    public function run(): void
    {
        $temas = [
            [
                'titulo' => 'Chequeos de Acuerdos',
                'ponente_cargo' => 'Esp Organización',
                'orden' => 1,
            ],
            [
                'titulo' => 'Información del director general',
                'ponente_cargo' => 'Dtora General',
                'orden' => 2,
            ],
            [
                'titulo' => 'Aprobación de acuerdos del comité de Caja',
                'ponente_cargo' => 'Esp Finanzas',
                'orden' => 3,
            ],
            [
                'titulo' => 'Aprobación de contratos',
                'ponente_cargo' => 'Dtor Económico',
                'orden' => 4,
            ],
        ];

        foreach ($temas as $tema) {
            PlantillaConsejoPunto::firstOrCreate(
                ['titulo' => $tema['titulo']],
                [
                    'area_id' => null,
                    'ponente_cargo' => $tema['ponente_cargo'],
                    'orden' => $tema['orden'],
                    'activo' => true,
                ]
            );
        }
    }
}