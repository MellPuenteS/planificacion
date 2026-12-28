<?php

namespace Tests\Feature\Filament\Resources;

use App\Filament\Resources\PlanMensuals\Pages\CreatePlanMensual;
use App\Filament\Resources\PlanMensuals\Pages\EditPlanMensual;
use App\Filament\Resources\PlanMensuals\Pages\ListPlanMensuals;
use App\Filament\Resources\PlanMensuals\Pages\ReportePlanMensual;
use App\Filament\Resources\PlanMensuals\Pages\ViewPlanMensual;
use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Models\Area;
use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlanMensualResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_director_only_sees_the_monthly_plans_of_their_area(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $otraArea = Area::create(['name' => 'Finanzas']);

        $director = $this->createUserWithRole('director', $area);
        $otroDirector = $this->createUserWithRole('director', $otraArea);

        $ownPlanMes = $this->createMonthlyPlan($director, $area);
        $otherPlanMes = $this->createMonthlyPlan($otroDirector, $otraArea);

        $this->actingAs($director);

        Livewire::test(ListPlanMensuals::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$ownPlanMes])
            ->assertCanNotSeeTableRecords([$otherPlanMes]);
    }

    public function test_administrator_sees_monthly_plans_from_every_director(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $otraArea = Area::create(['name' => 'Finanzas']);

        $administrator = $this->createUserWithRole('administrador');
        $director = $this->createUserWithRole('director', $area);
        $otroDirector = $this->createUserWithRole('director', $otraArea);

        $planMes = $this->createMonthlyPlan($director, $area);
        $otroPlanMes = $this->createMonthlyPlan($otroDirector, $otraArea);

        $this->actingAs($administrator);

        Livewire::test(ListPlanMensuals::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$planMes, $otroPlanMes]);
    }

    public function test_administrator_can_open_a_monthly_plan_detail(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $administrator = $this->createUserWithRole('administrador');
        $director = $this->createUserWithRole('director', $area);
        $planMes = $this->createMonthlyPlan($director, $area);

        $this->actingAs($administrator);

        Livewire::test(ViewPlanMensual::class, ['record' => $planMes->id])
            ->assertSuccessful()
            ->assertSee('Datos del plan')
            ->assertSee('Actividades del mes')
            ->assertSee('Reporte de cumplimiento');
    }

    public function test_specialist_cannot_access_the_monthly_plan_resource(): void
    {
        $specialist = $this->createUserWithRole('especialista');

        $this->actingAs($specialist);

        $this->assertFalse(PlanMensualResource::canAccess());

        Livewire::test(ListPlanMensuals::class)
            ->assertForbidden();
    }

    public function test_individual_plans_are_not_listed_as_monthly_plans(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $administrator = $this->createUserWithRole('administrador');
        $director = $this->createUserWithRole('director', $area);

        $monthlyPlan = $this->createMonthlyPlan($director, $area);
        $individualPlan = $this->createIndividualPlan($director, $area);

        $this->actingAs($administrator);

        Livewire::test(ListPlanMensuals::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$monthlyPlan])
            ->assertCanNotSeeTableRecords([$individualPlan]);
    }

    public function test_monthly_plan_totals_count_only_planned_tasks_and_separate_extraplan_tasks(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $director = $this->createUserWithRole('director', $area);
        $planMes = $this->createMonthlyPlan($director, $area);

        $planMes->items()->createMany([
            [
                'fecha' => '2026-11-02',
                'descripcion' => 'Cumplida',
                'estado' => PlanItem::ESTADO_CUMPLIDA,
            ],
            [
                'fecha' => '2026-11-03',
                'descripcion' => 'Incumplida',
                'estado' => PlanItem::ESTADO_INCUMPLIDA,
            ],
            [
                'fecha' => '2026-11-04',
                'descripcion' => 'Pospuesta',
                'estado' => PlanItem::ESTADO_POSPUESTA,
            ],
            [
                'fecha' => '2026-11-05',
                'descripcion' => 'Extraplan',
                'estado' => PlanItem::ESTADO_CUMPLIDA,
                'es_nueva' => true,
            ],
        ]);

        $totales = $planMes->totalesCumplimiento();

        $this->assertSame(3, $totales['planificadas']);
        $this->assertSame(1, $totales['cumplidas']);
        $this->assertSame(1, $totales['incumplidas']);
        $this->assertSame(1, $totales['pospuestas']);
        $this->assertSame(1, $totales['nuevas']);
        $this->assertSame(33.3, $totales['porcentaje']);
    }

    public function test_monthly_compliance_report_prints_chapters_groups_and_activities(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $director = $this->createUserWithRole('director', $area);
        $planMes = $this->createMonthlyPlan($director, $area);

        $planMes->update([
            'informe_cumplimiento' => [
                [
                    'numero' => 'I',
                    'nombre' => 'TRABAJO POLÍTICO IDEOLÓGICO Y DE ORGANIZACIÓN DEL PARTIDO',
                    'grupos' => [
                        [
                            'nombre' => 'PCC',
                            'actividades' => [
                                [
                                    'numero' => '1',
                                    'descripcion' => 'Reunión del núcleo del Partido',
                                    'dias' => '19',
                                    'cumplidas' => 1,
                                    'incumplidas' => 0,
                                    'suspendidas' => 0,
                                    'pospuestas' => 0,
                                    'pendientes_ejecutar' => 0,
                                    'pendientes_reportar' => 0,
                                    'tareas_extraplanes' => 0,
                                    'oace_area' => 'Secretaría General del PCC',
                                    'hora' => '16:30',
                                    'lugar' => 'Salón de Reuniones',
                                    'dirige' => 'Secretario General del PCC',
                                    'participantes' => 'Militantes del N/P',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $planMes->refresh();

        $informe = $planMes->informeMensual();
        $this->assertCount(1, $informe);
        $this->assertSame('I', $informe[0]['numero']);
        $this->assertSame('PCC', $informe[0]['grupos'][0]['nombre']);
        $this->assertSame('Reunión del núcleo del Partido', $informe[0]['grupos'][0]['actividades'][0]['descripcion']);
        $this->assertSame(1, $planMes->totalesInformeMensual()['cumplidas']);
        $this->assertSame(1, $planMes->totalesInformeMensual()['actividades']);

        $this->actingAs($director);

        Livewire::test(ReportePlanMensual::class, ['record' => $planMes->id])
            ->assertSuccessful()
            ->assertSee('TRABAJO POLÍTICO IDEOLÓGICO Y DE ORGANIZACIÓN DEL PARTIDO')
            ->assertSee('PCC')
            ->assertSee('Reunión del núcleo del Partido')
            ->assertSee('Secretaría General del PCC');

        $this->actingAs($director)
            ->get(route('reporte-cumplimiento.pdf', $planMes))
            ->assertOk();
    }

    public function test_monthly_plan_saves_the_chapters_of_the_compliance_report(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $director = $this->createUserWithRole('director', $area);
        $director->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'update_plan_trabajo',
            'guard_name' => 'web',
        ]));
        $planMes = $this->createMonthlyPlan($director, $area);

        $this->actingAs($director);

        Livewire::test(EditPlanMensual::class, ['record' => $planMes->id])
            ->fillForm([
                'informe_cumplimiento' => [
                    [
                        'numero' => 'I',
                        'nombre' => 'TRABAJO POLÍTICO IDEOLÓGICO Y DE ORGANIZACIÓN DEL PARTIDO',
                        'grupos' => [
                            [
                                'nombre' => 'PCC',
                                'actividades' => [
                                    [
                                        'numero' => '1',
                                        'descripcion' => 'Reunión del núcleo del Partido',
                                        'dias' => '19',
                                        'cumplidas' => 1,
                                        'incumplidas' => 0,
                                        'suspendidas' => 0,
                                        'pospuestas' => 0,
                                        'pendientes_ejecutar' => 0,
                                        'pendientes_reportar' => 0,
                                        'tareas_extraplanes' => 0,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $planMes->refresh();

        $this->assertSame(1, $planMes->totalesInformeMensual()['actividades']);
        $this->assertSame(1, $planMes->totalesInformeMensual()['cumplidas']);
    }

    public function test_director_can_create_a_monthly_plan_even_without_an_area_plan(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $director = $this->createUserWithRole('director', $area);
        $director->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'create_plan_trabajo',
            'guard_name' => 'web',
        ]));

        $this->actingAs($director);

        Livewire::test(ListPlanMensuals::class)
            ->assertSuccessful()
            ->assertSee('Crear plan del mes');

        Livewire::test(CreatePlanMensual::class)
            ->assertSuccessful()
            ->assertDontSee('Plan de trabajo')
            ->assertSee('se creará automáticamente al guardar')
            ->fillForm([
                'mes' => 4,
                'anio' => 2026,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $plan = PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_AREA)
            ->where('area_id', $area->id)
            ->where('anio', 2026)
            ->first();

        $this->assertNotNull($plan);

        $planMes = PlanMes::query()->where('plan_trabajo_id', $plan->id)->first();
        $this->assertNotNull($planMes);
        $this->assertSame(PlanMes::TIPO_MENSUAL, $planMes->tipo);
        $this->assertSame(4, $planMes->mes);
    }

    public function test_monthly_plan_row_actions_are_grouped_in_a_menu(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $administrator = $this->createUserWithRole('administrador');
        $director = $this->createUserWithRole('director', $area);
        $this->createMonthlyPlan($director, $area);

        $this->actingAs($administrator);

        Livewire::test(ListPlanMensuals::class)
            ->assertSuccessful()
            ->assertSeeHtml('fi-ac-icon-btn-group')
            ->assertSeeHtml('aria-label="Acciones"');
    }

    private function createUserWithRole(string $roleName, ?Area $area = null): User
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'view_any_plan_trabajo',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $user = User::factory()->create(['area_id' => $area?->id]);
        $user->assignRole($role);

        return $user;
    }

    private function createMonthlyPlan(User $user, Area $area): PlanMes
    {
        return $this->createPlanMes($user, $area, PlanTrabajo::TIPO_AREA, PlanMes::TIPO_MENSUAL);
    }

    private function createIndividualPlan(User $user, Area $area): PlanMes
    {
        return $this->createPlanMes($user, $area, PlanTrabajo::TIPO_INDIVIDUAL, PlanMes::TIPO_INDIVIDUAL);
    }

    private function createPlanMes(User $user, Area $area, string $tipoPlan, string $tipoMes): PlanMes
    {
        $plan = PlanTrabajo::query()->create([
            'tipo' => $tipoPlan,
            'ambito' => $tipoPlan === PlanTrabajo::TIPO_INDIVIDUAL
                ? PlanTrabajo::AMBITO_INDIVIDUAL
                : PlanTrabajo::AMBITO_AREA,
            'anio' => 2026,
            'mes' => null,
            'usuario_id' => $user->id,
            'area_id' => $area->id,
            'estado' => 'borrador',
        ]);

        return PlanMes::query()->create([
            'plan_trabajo_id' => $plan->id,
            'tipo' => $tipoMes,
            'mes' => 11,
            'estado' => PlanMes::ESTADO_BORRADOR,
        ]);
    }
}
