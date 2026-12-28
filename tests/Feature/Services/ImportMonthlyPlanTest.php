<?php

namespace Tests\Feature\Services;

use App\Models\DocumentoPlanificacion;
use App\Models\Objetivo;
use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\ImportMonthlyPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportMonthlyPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_a_monthly_plan_once_and_reuses_the_annual_plan(): void
    {
        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan mensual enero',
            'archivo_path' => 'documentos-planificacion/plan-mensual.docx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => 1024,
            'anio' => 2020,
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);
        $parsed = $this->parsedPlan();

        $first = app(ImportMonthlyPlan::class)->import($document, $parsed);
        $second = app(ImportMonthlyPlan::class)->import($document, $parsed);

        $this->assertSame($first['plan']->id, $second['plan']->id);
        $this->assertSame($first['plan_mes']->id, $second['plan_mes']->id);
        $this->assertDatabaseCount('planes_trabajo', 1);
        $this->assertDatabaseCount('plan_meses', 1);
        $this->assertDatabaseCount('objetivos', 1);
        $this->assertDatabaseCount('plan_items', 2);
        $this->assertSame(PlanTrabajo::TIPO_INDIVIDUAL, $first['plan']->tipo);
        $this->assertSame(PlanTrabajo::AMBITO_INDIVIDUAL, $first['plan']->ambito);
        $this->assertSame($user->id, $first['plan']->usuario_id);
        $this->assertSame(1, $first['plan_mes']->mes);
        $this->assertSame('Ana Pérez', $first['plan_mes']->aprobado_por);
        $this->assertSame('Luis Gómez', $first['plan_mes']->elaborado_por);
        $block = PlanItem::query()
            ->where('plan_mes_id', $first['plan_mes']->id)
            ->whereDate('fecha', '2020-01-01')
            ->where('hora_inicio', '09:30')
            ->firstOrFail();

        $this->assertSame('10:00', $block->hora_fin);
        $this->assertSame('Revisar correo y nuevas indicaciones', $block->descripcion);
        $this->assertFalse($block->es_titular);
        $this->assertDatabaseHas('objetivos', [
            'plan_mes_id' => $first['plan_mes']->id,
            'descripcion' => 'Revisar correo',
            'lineamiento' => 'Lineamiento 1',
        ]);
        $this->assertSame(1, Objetivo::query()->where('plan_mes_id', $first['plan_mes']->id)->count());
        $this->assertSame(2, PlanItem::query()->where('plan_mes_id', $first['plan_mes']->id)->count());
        $this->assertSame(PlanMes::ESTADO_BORRADOR, $first['plan_mes']->estado);
    }

    /**
     * @return array<string, mixed>
     */
    private function parsedPlan(): array
    {
        return [
            'mes' => 1,
            'anio' => 2020,
            'aprobado_por' => 'Ana Pérez',
            'aprobado_por_cargo' => 'Directora',
            'elaborado_por' => 'Luis Gómez',
            'elaborado_por_cargo' => 'Especialista',
            'tareas' => [
                ['descripcion' => 'Revisar correo', 'lineamiento' => 'Lineamiento 1'],
            ],
            'dias' => [
                [
                    'fecha' => '2020-01-01',
                    'etiqueta' => 'Lunes 1',
                    'titular' => 'Revisar correo',
                    'bloques' => [
                        ['hora_inicio' => '09:30', 'hora_fin' => '10:00', 'descripcion' => 'Revisar correo y nuevas indicaciones'],
                    ],
                ],
            ],
            'warnings' => [],
        ];
    }
}
