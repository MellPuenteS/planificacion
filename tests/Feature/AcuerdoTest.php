<?php

namespace Tests\Feature;

use App\Models\Acuerdo;
use App\Models\ConsejoDireccion;
use App\Models\PlantillaConsejoAcuerdo;
use App\Models\User;
use App\Services\AcuerdoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcuerdoTest extends TestCase
{
    use RefreshDatabase;

    public function test_abrir_anio_crea_fijos_primero_y_es_idempotente(): void
    {
        PlantillaConsejoAcuerdo::create([
            'descripcion' => 'Acuerdo fijo 1',
            'orden' => 1,
            'activo' => true,
        ]);

        $service = app(AcuerdoService::class);
        $r1 = $service->abrirAnio(2026);
        $r2 = $service->abrirAnio(2026);

        $this->assertEquals(1, $r1['fijos_creados']);
        $this->assertEquals(0, $r2['fijos_creados']);
        $this->assertEquals(1, Acuerdo::where('anio', 2026)->where('es_fijo', true)->count());
    }

    public function test_numeracion_unica_por_anio(): void
    {
        $service = app(AcuerdoService::class);
        $a1 = $service->crear(['descripcion' => 'A1', 'fecha_creacion' => '2026-01-01']);
        $a2 = $service->crear(['descripcion' => 'A2', 'fecha_creacion' => '2026-01-02']);

        $this->assertNotEquals($a1->numero, $a2->numero);
    }

    public function test_chequear_no_cumplido_reasigna_consejo(): void
    {
        $consejo = ConsejoDireccion::create([
            'fecha_hora' => now()->addDays(10),
            'tipo' => 'ordinario',
            'estado' => 'programado',
        ]);

        $acuerdo = Acuerdo::create([
            'consejo_direccion_id' => $consejo->id,
            'descripcion' => 'A',
            'fecha_cumplimiento' => now()->addDays(5),
            'estado' => 'pendiente',
            'anio' => 2026,
            'numero' => 1,
        ]);

        $service = app(AcuerdoService::class);
        $service->chequear($acuerdo, ['resultado' => 'no_cumplido'], $consejo);

        $this->assertEquals('no_cumplido', $acuerdo->fresh()->estado);
        $this->assertEquals(1, $acuerdo->fresh()->veces_no_cumplido);
    }
}