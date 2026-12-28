<?php

namespace Tests\Feature;

use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\MonthlyPlanPdfExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MonthlyPlanPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_exports_the_individual_plan_with_tasks_lineamientos_and_weekly_calendar(): void
    {
        $specialist = User::factory()->create(['name' => 'Yamnet Bell Vinent']);
        $plan = $this->individualPlan($specialist, 2020, 6);
        $planMes = $this->monthPlan($plan, 6, [
            'aprobado_por' => 'Ángel Corrales Ávila',
            'aprobado_por_cargo' => 'Director de Seguridad y Protección',
            'elaborado_por' => 'Yamnet Bell Vinent',
            'elaborado_por_cargo' => 'Especialista B seg Tec de la Inf en Soportes Informáticos',
            'tareas_principales' => [
                ['descripcion' => 'Tarea capturada manualmente', 'lineamiento' => '4'],
            ],
        ]);

        $planMes->objetivos()->create([
            'plan_trabajo_id' => $plan->id,
            'tipo' => 'tarea',
            'descripcion' => 'Evaluar y controlar la seguridad informática de la empresa',
            'lineamiento' => '6',
            'orden' => 1,
        ]);

        $planMes->items()->createMany([
            [
                'fecha' => '2020-06-01',
                'hora_inicio' => '07:00',
                'hora_fin' => '07:30',
                'descripcion' => 'Organizar y limpiar puesto de trabajo',
                'estado' => PlanItem::ESTADO_PENDIENTE,
            ],
            [
                'fecha' => '2020-06-01',
                'descripcion' => 'Revisar trazas de navegación y correo',
                'estado' => PlanItem::ESTADO_PENDIENTE,
            ],
        ]);

        $exporter = app(MonthlyPlanPdfExporter::class);

        $this->assertSame(
            'PLAN DE TRABAJO INDIVIDUAL PARA EL MES DE JUNIO DEL 2020',
            $exporter->titulo($planMes),
        );
        $this->assertSame('plan-individual-2020-06.pdf', $exporter->filename($planMes));

        $tareas = $exporter->tareas($planMes);

        $this->assertCount(2, $tareas);
        $this->assertSame('Evaluar y controlar la seguridad informática de la empresa', $tareas[0]['descripcion']);
        $this->assertSame('6', $tareas[0]['lineamiento']);
        $this->assertSame('Tarea capturada manualmente', $tareas[1]['descripcion']);
        $this->assertSame('4', $tareas[1]['lineamiento']);

        $semanas = $exporter->semanas($planMes);

        $this->assertCount(5, $semanas);

        $primerDia = $semanas[0][0];
        $this->assertSame('2020-06-01', $primerDia['fecha']);
        $this->assertSame('Lunes', $primerDia['nombre']);
        $this->assertSame(1, $primerDia['dia']);
        $this->assertTrue($primerDia['del_mes']);

        $conHora = collect($primerDia['entradas'])->firstWhere('hora', '07:00–07:30');
        $this->assertNotNull($conHora);
        $this->assertSame('Organizar y limpiar puesto de trabajo', $conHora['descripcion']);
        $this->assertTrue(collect($primerDia['entradas'])->contains(
            fn (array $entrada): bool => $entrada['hora'] === null
                && $entrada['descripcion'] === 'Revisar trazas de navegación y correo',
        ), 'La tarea titular no tiene hora.');

        $ultimaSemana = $semanas[4];
        $this->assertSame(29, $ultimaSemana[0]['dia']);
        $this->assertSame(30, $ultimaSemana[1]['dia']);
        $this->assertFalse($ultimaSemana[2]['del_mes']);
        $this->assertSame([], $ultimaSemana[2]['entradas']);

        $html = view('pdf.plan-mensual', [
            'plan' => $planMes,
            'tareas' => $tareas,
            'semanas' => $semanas,
            'titulo' => $exporter->titulo($planMes),
        ])->render();

        $this->assertStringContainsString('PLAN DE TRABAJO INDIVIDUAL PARA EL MES DE JUNIO DEL 2020', $html);
        $this->assertStringContainsString('Ángel Corrales Ávila', $html);
        $this->assertStringContainsString('TAREAS PRINCIPALES', $html);
        $this->assertStringContainsString('Evaluar y controlar la seguridad informática de la empresa', $html);
        $this->assertStringContainsString('(Lineamiento: 6)', $html);
        $this->assertStringContainsString('Tarea capturada manualmente', $html);
        $this->assertStringContainsString('Lunes 1', $html);
        $this->assertStringContainsString('07:00–07:30', $html);
        $this->assertStringContainsString('Organizar y limpiar puesto de trabajo', $html);
        $this->assertStringContainsString('Yamnet Bell Vinent', $html);
    }

    public function test_it_reads_legacy_tasks_written_with_the_lineamiento_in_the_text(): void
    {
        $specialist = User::factory()->create();
        $plan = $this->individualPlan($specialist, 2020, 6);
        $planMes = $this->monthPlan($plan, 6, [
            'tareas_principales' => [
                'Evaluar la seguridad informática (Lineamiento: 6)',
                'Capacitar a los trabajadores',
            ],
        ]);

        $this->assertSame([
            ['descripcion' => 'Evaluar la seguridad informática', 'lineamiento' => '6'],
            ['descripcion' => 'Capacitar a los trabajadores', 'lineamiento' => null],
        ], $planMes->tareasPrincipales());
    }

    public function test_specialist_can_download_the_pdf_of_their_individual_plan(): void
    {
        $role = Role::query()->create([
            'name' => 'especialista',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::query()->create([
            'name' => 'view_any_plan_trabajo',
            'guard_name' => 'web',
        ]));

        $specialist = User::factory()->create();
        $specialist->assignRole($role);

        $plan = $this->individualPlan($specialist, 2020, 6);
        $planMes = $this->monthPlan($plan, 6);

        $response = $this->actingAs($specialist)
            ->get(route('plan-mensual.pdf', $planMes));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    private function individualPlan(User $user, int $anio, int $mes): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
            'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
            'anio' => $anio,
            'mes' => null,
            'usuario_id' => $user->id,
            'estado' => PlanMes::ESTADO_BORRADOR,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function monthPlan(PlanTrabajo $plan, int $mes, array $attributes = []): PlanMes
    {
        return PlanMes::query()->create(array_merge([
            'plan_trabajo_id' => $plan->id,
            'tipo' => PlanMes::TIPO_INDIVIDUAL,
            'mes' => $mes,
            'estado' => PlanMes::ESTADO_BORRADOR,
        ], $attributes));
    }
}
