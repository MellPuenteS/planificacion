<?php

namespace Tests\Feature;

use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\AnnualGeneralPlanPdfExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlanAnualGeneralPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_download_the_annual_general_plan_as_pdf(): void
    {
        $administrator = $this->administrator();
        $plan = $this->generalPlan($administrator, 2027);

        $activity = $plan->actividades()->create([
            'descripcion' => 'Reunión del Comité',
            'nivel' => 'actividad',
            'orden' => 1,
            'dirige' => 'Presidente',
            'lugar' => 'Salón principal',
        ]);
        $activity->ocurrencias()->create([
            'fecha_inicio' => '2027-03-10',
            'fecha_fin' => '2027-05-15',
        ]);

        $response = $this->actingAs($administrator)
            ->get(route('plan-anual-general.pdf', $plan));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertDownload('plan-anual-rhd-2027.pdf');
        $this->assertStringStartsWith('%PDF', $response->streamedContent());
    }

    public function test_guest_is_redirected_to_the_panel_login(): void
    {
        $plan = $this->generalPlan($this->administrator(), 2027);

        $this->get(route('plan-anual-general.pdf', $plan))
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_non_administrator_cannot_download_the_pdf(): void
    {
        $role = Role::query()->create(['name' => 'director', 'guard_name' => 'web']);
        $role->givePermissionTo($this->permission('view_any_plan_trabajo'));

        $director = User::factory()->create();
        $director->assignRole($role);

        $plan = $this->generalPlan($this->administrator(), 2027);

        $this->actingAs($director)
            ->get(route('plan-anual-general.pdf', $plan))
            ->assertForbidden();
    }

    public function test_only_general_plans_can_be_exported(): void
    {
        $administrator = $this->administrator();
        $plan = PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_AREA,
            'anio' => 2027,
            'usuario_id' => $administrator->id,
        ]);

        $this->actingAs($administrator)
            ->get(route('plan-anual-general.pdf', $plan))
            ->assertNotFound();
    }

    public function test_exporter_marks_every_month_covered_by_an_occurrence(): void
    {
        $plan = $this->generalPlan($this->administrator(), 2027);

        $activity = $plan->actividades()->create([
            'descripcion' => 'Actividad de varios meses',
            'nivel' => 'actividad',
            'orden' => 1,
            'participantes' => 'Comité de dirección',
            'hora_inicio' => '09:00',
        ]);
        $activity->ocurrencias()->create([
            'fecha_inicio' => '2027-03-10',
            'fecha_fin' => '2027-05-15',
        ]);

        $outside = $plan->actividades()->create([
            'descripcion' => 'Actividad de otro año',
            'nivel' => 'actividad',
            'orden' => 2,
        ]);
        $outside->ocurrencias()->create([
            'fecha_inicio' => '2026-12-20',
            'fecha_fin' => '2027-01-05',
        ]);

        $rows = app(AnnualGeneralPlanPdfExporter::class)->rows($plan);

        $this->assertCount(2, $rows);
        $this->assertSame('Comité de dirección', $rows[0]['participantes']);
        $this->assertSame('09:00', $rows[0]['hora']);

        $this->assertSame(['10-31'], $rows[0]['months'][3]);
        $this->assertSame(['1-30'], $rows[0]['months'][4]);
        $this->assertSame(['1-15'], $rows[0]['months'][5]);
        $this->assertSame([], $rows[0]['months'][6]);

        $this->assertSame(['1-5'], $rows[1]['months'][1]);
        $this->assertSame([], $rows[1]['months'][2]);
        $this->assertSame([], $rows[1]['months'][12]);
    }

    public function test_exporter_writes_only_the_day_in_each_month(): void
    {
        $plan = $this->generalPlan($this->administrator(), 2027);

        $activity = $plan->actividades()->create([
            'descripcion' => 'Actividad de un día',
            'nivel' => 'actividad',
            'orden' => 1,
        ]);
        $activity->ocurrencias()->create([
            'fecha_inicio' => '2027-03-02',
        ]);
        $activity->ocurrencias()->create([
            'fecha_inicio' => '2027-03-15',
        ]);

        $rows = app(AnnualGeneralPlanPdfExporter::class)->rows($plan);

        $this->assertSame(['2', '15'], $rows[0]['months'][3]);
        $this->assertSame([], $rows[0]['months'][4]);
    }

    public function test_exporter_keeps_chapters_and_groups_as_full_width_rows(): void
    {
        $plan = $this->generalPlan($this->administrator(), 2027);

        $chapter = $plan->actividades()->create([
            'descripcion' => 'I. TRABAJO POLÍTICO',
            'nivel' => 'capitulo',
            'orden' => 1,
        ]);
        $group = $plan->actividades()->create([
            'descripcion' => 'PCC',
            'nivel' => 'grupo',
            'distintivo' => 'Seguimiento',
            'parent_id' => $chapter->id,
            'orden' => 2,
        ]);
        $plan->actividades()->create([
            'descripcion' => 'Actividad vinculada',
            'nivel' => 'actividad',
            'parent_id' => $group->id,
            'orden' => 3,
        ]);
        $emptyChapter = $plan->actividades()->create([
            'descripcion' => 'II. CAPÍTULO VACÍO',
            'nivel' => 'capitulo',
            'orden' => 4,
        ]);
        $plan->actividades()->create([
            'descripcion' => 'Grupo vacío',
            'nivel' => 'grupo',
            'parent_id' => $emptyChapter->id,
            'orden' => 5,
        ]);

        $rows = app(AnnualGeneralPlanPdfExporter::class)->rows($plan);

        $this->assertSame(['capitulo', 'grupo', 'actividad'], array_column($rows, 'nivel'));
        $this->assertSame('I. TRABAJO POLÍTICO', $rows[0]['descripcion']);
        $this->assertSame('PCC', $rows[1]['descripcion']);
        $this->assertSame('Seguimiento', $rows[1]['distintivo']);
        $this->assertNull($rows[0]['numero']);
        $this->assertNull($rows[1]['numero']);

        $html = view('pdf.plan-anual-general', [
            'plan' => $plan,
            'objetivos' => [],
            'tareas' => [],
            'rows' => $rows,
            'monthLabels' => AnnualGeneralPlanPdfExporter::MONTH_LABELS,
        ])->render();

        $this->assertMatchesRegularExpression('/PCC\s*—\s*Seguimiento/u', $html);
        $this->assertStringNotContainsString('II. CAPÍTULO VACÍO', $html);
        $this->assertStringNotContainsString('Grupo vacío', $html);
    }

    public function test_pdf_exports_objectives_with_their_indicators_and_tasks_before_the_activities(): void
    {
        $plan = $this->generalPlan($this->administrator(), 2027);
        $objetivo = $plan->objetivos()->create([
            'tipo' => 'objetivo',
            'descripcion' => 'Garantizar la estabilidad tecnológica',
            'lineamiento' => 'Lineamiento institucional',
            'orden' => 1,
        ]);
        $objetivo->indicadores()->createMany([
            ['indicador' => 'Disponibilidad de servicios', 'um' => '%', 'meta' => '95', 'orden' => 1],
            ['indicador' => 'Incidentes resueltos', 'um' => 'Unidades', 'meta' => '40', 'orden' => 2],
        ]);
        $plan->objetivos()->create([
            'tipo' => 'tarea',
            'descripcion' => 'Actualizar el inventario de equipos',
            'lineamiento' => 'Lineamiento de control interno',
            'orden' => 2,
        ]);
        $plan->actividades()->create([
            'descripcion' => 'Mantenimiento preventivo',
            'nivel' => 'actividad',
            'orden' => 1,
        ]);

        $exporter = app(AnnualGeneralPlanPdfExporter::class);
        $objectives = $exporter->objetivos($plan);
        $tasks = $exporter->tareas($plan);

        $this->assertCount(1, $objectives);
        $this->assertSame(1, $objectives[0]['numero']);
        $this->assertSame('Garantizar la estabilidad tecnológica', $objectives[0]['descripcion']);
        $this->assertCount(2, $objectives[0]['indicadores']);
        $this->assertSame('Disponibilidad de servicios', $objectives[0]['indicadores'][0]['indicador']);
        $this->assertSame('%', $objectives[0]['indicadores'][0]['um']);
        $this->assertSame('95', $objectives[0]['indicadores'][0]['meta']);
        $this->assertSame('40', $objectives[0]['indicadores'][1]['meta']);

        $this->assertCount(1, $tasks);
        $this->assertSame('Actualizar el inventario de equipos', $tasks[0]['descripcion']);
        $this->assertSame('Lineamiento de control interno', $tasks[0]['lineamiento']);

        $html = view('pdf.plan-anual-general', [
            'plan' => $plan,
            'objetivos' => $objectives,
            'tareas' => $tasks,
            'rows' => $exporter->rows($plan),
            'monthLabels' => AnnualGeneralPlanPdfExporter::MONTH_LABELS,
        ])->render();

        $this->assertStringContainsString('Documento confidencial', $html);
        $this->assertStringContainsString('Plan Anual RHD 2027', $html);
        $this->assertStringContainsString('Garantizar la estabilidad tecnológica', $html);
        $this->assertStringContainsString('Incidentes resueltos', $html);
        $this->assertStringContainsString('Actualizar el inventario de equipos', $html);

        $objectivesPosition = mb_strpos($html, '<div class="section-title">Objetivos</div>');
        $tasksPosition = mb_strpos($html, '<div class="section-title">Tareas</div>');
        $activitiesPosition = mb_strpos($html, '<div class="section-title">Actividades</div>');

        $this->assertLessThan($tasksPosition, $objectivesPosition);
        $this->assertLessThan($activitiesPosition, $tasksPosition);
    }

    private function administrator(): User
    {
        $role = Role::query()->create(['name' => 'administrador', 'guard_name' => 'web']);
        $role->givePermissionTo([
            $this->permission('view_any_plan_trabajo'),
        ]);

        $administrator = User::factory()->create();
        $administrator->assignRole($role);

        return $administrator;
    }

    private function generalPlan(User $user, int $year): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'anio' => $year,
            'usuario_id' => $user->id,
        ]);
    }

    private function permission(string $name): Permission
    {
        return Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }
}
