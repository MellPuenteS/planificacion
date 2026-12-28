<?php

namespace Tests\Feature\Filament\Resources;

use App\Filament\Resources\PlanIndividuals\Pages\CreatePlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\EditPlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\ListEspecialistasPlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\ListPlanIndividuals;
use App\Filament\Resources\PlanIndividuals\Pages\ReportePlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\VerAnioPlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\VerEspecialistaPlanIndividual;
use App\Filament\Resources\PlanIndividuals\Pages\ViewPlanIndividual;
use App\Filament\Resources\PlanIndividuals\PlanIndividualResource;
use App\Filament\Resources\PlanMensuals\Schemas\PlanMensualForm;
use App\Filament\Resources\PlanTrabajos\PlanTrabajoResource;
use App\Models\Actividad;
use App\Models\Area;
use App\Models\Chumano\Cargo;
use App\Models\Chumano\EscalaSalarial;
use App\Models\Objetivo;
use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\Hierarchy\ActivityAssignmentService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PlanIndividualResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_specialist_only_sees_their_own_individual_plans(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $otherSpecialist = $this->createUserWithRole('especialista', $area);

        $ownPlanMes = $this->createIndividualPlan($specialist, $area);
        $otherPlanMes = $this->createIndividualPlan($otherSpecialist, $area);

        $this->actingAs($specialist);

        Livewire::test(ListPlanIndividuals::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$ownPlanMes])
            ->assertCanNotSeeTableRecords([$otherPlanMes]);
    }

    public function test_administrator_sees_individual_plans_from_every_specialist(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $otraArea = Area::create(['name' => 'Comercial']);

        $administrator = $this->createUserWithRole('administrador');
        $specialist = $this->createUserWithRole('especialista', $area);
        $otherSpecialist = $this->createUserWithRole('especialista', $otraArea);

        $planMes = $this->createIndividualPlan($specialist, $area);
        $otherPlanMes = $this->createIndividualPlan($otherSpecialist, $otraArea);

        $this->actingAs($administrator);

        Livewire::test(ListPlanIndividuals::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$planMes, $otherPlanMes]);
    }

    public function test_monthly_plans_are_not_listed_as_individual_plans(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $administrator = $this->createUserWithRole('administrador');
        $specialist = $this->createUserWithRole('especialista', $area);

        $individualPlan = $this->createIndividualPlan($specialist, $area);
        $monthlyPlan = $this->createMonthlyPlan($specialist, $area);

        $this->actingAs($administrator);

        Livewire::test(ListPlanIndividuals::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$individualPlan])
            ->assertCanNotSeeTableRecords([$monthlyPlan]);
    }

    public function test_administrator_can_only_view_an_individual_plan_detail(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $administrator = $this->createUserWithRole('administrador');
        $administrator->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'update_plan_trabajo',
            'guard_name' => 'web',
        ]));
        $specialist = $this->createUserWithRole('especialista', $area);
        $planMes = $this->createIndividualPlan($specialist, $area);

        $this->actingAs($administrator);

        Livewire::test(ViewPlanIndividual::class, ['record' => $planMes->id])
            ->assertSuccessful()
            ->assertSee('Plan individual')
            ->assertSee('Tareas principales')
            ->assertSee('Reporte de cumplimiento')
            ->assertDontSee('Exportar PDF')
            ->assertDontSee('Calendario del mes');

        $this->get(PlanIndividualResource::getUrl('edit', ['record' => $planMes]))
            ->assertForbidden();
        $this->get(PlanIndividualResource::getUrl('calendario', ['record' => $planMes]))
            ->assertForbidden();
        $this->get(PlanIndividualResource::getUrl('reporte', ['record' => $planMes]))
            ->assertForbidden();
    }

    public function test_specialist_can_save_the_main_tasks_of_their_individual_plan(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $specialist->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'update_plan_trabajo',
            'guard_name' => 'web',
        ]));
        $planMes = $this->createIndividualPlan($specialist, $area);

        $this->actingAs($specialist);

        Livewire::test(EditPlanIndividual::class, ['record' => $planMes->id])
            ->fillForm([
                'tareas_principales' => [
                    ['descripcion' => 'Evaluar y controlar la seguridad informática', 'lineamiento' => '6'],
                    ['descripcion' => 'Capacitar a los trabajadores', 'lineamiento' => '6'],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $planMes->refresh();

        $this->assertSame([
            ['descripcion' => 'Evaluar y controlar la seguridad informática', 'lineamiento' => '6'],
            ['descripcion' => 'Capacitar a los trabajadores', 'lineamiento' => '6'],
        ], $planMes->tareasPrincipales());
    }

    public function test_specialist_can_open_the_compliance_report_of_their_individual_plan(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $planMes = $this->createIndividualPlan($specialist, $area);

        $planMes->objetivos()->create([
            'plan_trabajo_id' => $planMes->plan_trabajo_id,
            'tipo' => Objetivo::TIPO_TAREA,
            'descripcion' => 'Evaluar y controlar la seguridad informática',
            'lineamiento' => '6',
            'orden' => 1,
        ]);

        $planMes->items()->createMany([
            [
                'fecha' => '2026-11-02',
                'descripcion' => 'Cumplida',
                'estado' => PlanItem::ESTADO_CUMPLIDA,
            ],
            [
                'fecha' => '2026-11-03',
                'descripcion' => 'Pendiente',
                'estado' => PlanItem::ESTADO_PENDIENTE,
            ],
        ]);

        $this->actingAs($specialist);

        Livewire::test(ReportePlanIndividual::class, ['record' => $planMes->id])
            ->assertSuccessful()
            ->assertSee('Informe resumen del cumplimiento del plan de trabajo individual')
            ->assertSee('Para el mes de Noviembre año 2026')
            ->assertSee('a) Breve valoración cualitativa sobre el cumplimiento de las tareas principales del mes.')
            ->assertSee('Cargo del que presenta el informe')
            ->assertSee('Nombre (s), apellidos del que presenta el informe');
    }

    public function test_specialist_can_download_the_compliance_report_pdf_of_their_individual_plan(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $planMes = $this->createIndividualPlan($specialist, $area);

        $response = $this->actingAs($specialist)
            ->get(route('reporte-cumplimiento.pdf', $planMes));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_specialist_cannot_download_the_compliance_report_of_another_specialist(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $otherSpecialist = $this->createUserWithRole('especialista', $area);
        $planMes = $this->createIndividualPlan($otherSpecialist, $area);

        $this->actingAs($specialist)
            ->get(route('reporte-cumplimiento.pdf', $planMes))
            ->assertForbidden();
    }

    public function test_monthly_plan_detail_is_not_reachable_through_the_individual_resource(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $administrator = $this->createUserWithRole('administrador');
        $specialist = $this->createUserWithRole('especialista', $area);
        $monthlyPlan = $this->createMonthlyPlan($specialist, $area);

        $this->actingAs($administrator);

        Livewire::test(ViewPlanIndividual::class, ['record' => $monthlyPlan->id])
            ->assertNotFound();
    }

    public function test_individual_resource_is_not_available_to_directors(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $director = $this->createUserWithRole('director', $area);

        $this->actingAs($director);

        $this->assertFalse(PlanIndividualResource::canAccess());
    }

    public function test_specialist_can_create_an_individual_plan_even_without_an_annual_plan(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $specialist->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'create_plan_trabajo',
            'guard_name' => 'web',
        ]));

        $this->actingAs($specialist);

        Livewire::test(CreatePlanIndividual::class)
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
            ->where('tipo', PlanTrabajo::TIPO_INDIVIDUAL)
            ->where('usuario_id', $specialist->id)
            ->where('anio', 2026)
            ->first();

        $this->assertNotNull($plan);

        $planMes = PlanMes::query()->where('plan_trabajo_id', $plan->id)->first();
        $this->assertNotNull($planMes);
        $this->assertSame(PlanMes::TIPO_INDIVIDUAL, $planMes->tipo);
        $this->assertSame(4, $planMes->mes);
    }

    public function test_administrator_browses_specialists_years_and_months_hierarchically(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $administrator = $this->createUserWithRole('administrador');
        $specialist = $this->createUserWithRole('especialista', $area);
        $otherSpecialist = $this->createUserWithRole('especialista', $area);

        $plan2026 = $this->createIndividualPlanIn($specialist, $area, 2026, 3);
        $plan2025 = $this->createIndividualPlanIn($specialist, $area, 2025, 12);
        $otherPlan = $this->createIndividualPlanIn($otherSpecialist, $area, 2026, 7);

        $this->actingAs($administrator);

        // Nivel 1: especialistas
        Livewire::test(ListEspecialistasPlanIndividual::class)
            ->assertSuccessful()
            ->assertSee($specialist->name)
            ->assertSee($otherSpecialist->name)
            ->assertSee('<table', escape: false)
            ->assertSee('wire:model.live="areaId"', escape: false)
            ->assertSee('Informática')
            ->assertSee('Planes')
            ->assertSee('2026')
            ->assertSee('2025')
            ->assertDontSee('Crear plan individual')
            ->assertDontSee('Editar')
            ->assertDontSee('Calendario')
            ->assertDontSee('Reporte de cumplimiento')
            ->assertDontSee('Exportar PDF');

        // Nivel 2: años del especialista
        Livewire::test(VerEspecialistaPlanIndividual::class, ['usuario' => $specialist->id])
            ->assertSuccessful()
            ->assertSee('2026')
            ->assertSee('2025')
            ->assertDontSee($otherSpecialist->name);

        // Nivel 3: meses con planes del año elegido
        Livewire::test(VerAnioPlanIndividual::class, [
            'usuario' => $specialist->id,
            'anio' => 2026,
        ])
            ->assertSuccessful()
            ->assertSee('Marzo 2026')
            ->assertSee(PlanIndividualResource::getUrl('view', ['record' => $plan2026]), escape: false)
            ->assertDontSee(PlanIndividualResource::getUrl('view', ['record' => $plan2025]), escape: false)
            ->assertDontSee(PlanIndividualResource::getUrl('view', ['record' => $otherPlan]), escape: false)
            ->assertDontSee('Diciembre 2025')
            ->assertDontSee('Julio 2026');
    }

    public function test_specialist_cannot_access_the_administrator_specialist_hierarchy(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);

        $this->actingAs($specialist)
            ->get(PlanIndividualResource::getUrl('especialistas'))
            ->assertForbidden();
    }

    public function test_navigation_entry_points_administrators_to_the_hierarchy_and_specialists_to_their_plans(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $administrator = $this->createUserWithRole('administrador');
        $specialist = $this->createUserWithRole('especialista', $area);

        $this->actingAs($administrator);
        $this->assertSame(
            PlanIndividualResource::getUrl('especialistas'),
            PlanIndividualResource::getNavigationUrl(),
        );
        $this->assertSame('Planes individuales por especialista', PlanIndividualResource::getNavigationLabel());

        $this->actingAs($specialist);
        $this->assertSame(
            PlanIndividualResource::getUrl('especialista', ['usuario' => $specialist->id]),
            PlanIndividualResource::getNavigationUrl(),
        );
        $this->assertSame('Mis planes individuales', PlanIndividualResource::getNavigationLabel());
    }

    public function test_specialist_role_takes_priority_for_dual_role_users_without_removing_admin_access(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $otherSpecialist = $this->createUserWithRole('especialista', $area);
        $administratorRole = Role::query()->firstOrCreate([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'view_any_plan_trabajo',
            'guard_name' => 'web',
        ]));
        $specialist->assignRole($administratorRole);
        $ownPlan = $this->createIndividualPlanIn($specialist, $area, 2026, 3);
        $otherPlan = $this->createIndividualPlanIn($otherSpecialist, $area, 2026, 4);

        $this->actingAs($specialist);

        $this->assertSame('Mis planes individuales', PlanIndividualResource::getNavigationLabel());
        $this->assertSame(
            PlanIndividualResource::getUrl('especialista', ['usuario' => $specialist->id]),
            PlanIndividualResource::getNavigationUrl(),
        );
        $this->assertTrue(PlanTrabajoResource::canAccess());

        Livewire::test(ListPlanIndividuals::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$ownPlan])
            ->assertCanNotSeeTableRecords([$otherPlan]);

        Livewire::test(VerEspecialistaPlanIndividual::class, ['usuario' => $specialist->id])
            ->assertSuccessful()
            ->assertSee($specialist->name)
            ->assertDontSee($otherSpecialist->name)
            ->assertDontSee('Ver planes de especialistas');

        Livewire::test(VerAnioPlanIndividual::class, [
            'usuario' => $specialist->id,
            'anio' => 2026,
        ])->assertSuccessful();

        $this->get(PlanIndividualResource::getUrl('especialista', [
            'usuario' => $otherSpecialist->id,
        ]))->assertSuccessful();

        $this->get(PlanIndividualResource::getUrl('especialistas'))->assertSuccessful();
    }

    public function test_specialist_with_administrator_role_can_manage_only_their_own_individual_months(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $otherSpecialist = $this->createUserWithRole('especialista', $area);
        $administratorRole = Role::query()->firstOrCreate([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo([
            Permission::query()->firstOrCreate([
                'name' => 'create_plan_trabajo',
                'guard_name' => 'web',
            ]),
            Permission::query()->firstOrCreate([
                'name' => 'update_plan_trabajo',
                'guard_name' => 'web',
            ]),
        ]);
        $specialist->assignRole($administratorRole);

        $ownPlan = $this->createIndividualPlan($specialist, $area);
        $otherPlan = $this->createIndividualPlan($otherSpecialist, $area);

        $this->actingAs($specialist);

        $this->assertTrue(PlanIndividualResource::canEdit($ownPlan));
        $this->assertFalse(PlanIndividualResource::canEdit($otherPlan));
        $this->assertSame(
            [$ownPlan->plan_trabajo_id],
            array_keys(PlanMensualForm::opcionesPlanes(PlanMes::TIPO_INDIVIDUAL)),
        );

        try {
            PlanMensualForm::resolverPlanTrabajo(
                $specialist,
                ['plan_trabajo_id' => $otherPlan->plan_trabajo_id],
                PlanMes::TIPO_INDIVIDUAL,
            );
            $this->fail("A specialist must not select another person's individual plan.");
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_specialist_with_an_area_admin_position_keeps_access_to_their_own_individual_plan(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $cargo = Cargo::create(['name' => 'Especialista principal']);
        $escala = EscalaSalarial::create([
            'grupo' => 'XVI',
            'name' => 'Grupo XVI',
        ]);
        $area->cargos()->attach($cargo->id, [
            'plazas' => 1,
            'categoria_ocupacional' => 'T',
            'nivel_escolar' => 'NS',
            'escala_salarial_id' => $escala->id,
            'admin' => true,
        ]);

        $specialist = $this->createUserWithRole('especialista', $area);
        $specialist->update(['cargo_id' => $cargo->id]);
        $plan = PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
            'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
            'anio' => 2026,
            'mes' => null,
            'usuario_id' => $specialist->id,
            'area_id' => null,
            'estado' => 'borrador',
        ]);
        $planMes = PlanMes::query()->create([
            'plan_trabajo_id' => $plan->id,
            'tipo' => PlanMes::TIPO_INDIVIDUAL,
            'mes' => 4,
            'anio' => 2026,
            'estado' => PlanMes::ESTADO_BORRADOR,
        ]);

        $this->actingAs($specialist);

        Livewire::test(ListPlanIndividuals::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$planMes]);
    }

    public function test_specialist_can_start_the_first_plan_from_their_personal_overview(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $specialist->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'create_plan_trabajo',
            'guard_name' => 'web',
        ]));

        $this->actingAs($specialist);

        $component = Livewire::test(VerEspecialistaPlanIndividual::class, [
            'usuario' => $specialist->id,
        ])
            ->assertSuccessful()
            ->assertSee('Crear plan individual')
            ->callAction('crearPlan');

        $planAnual = PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_INDIVIDUAL)
            ->where('usuario_id', $specialist->id)
            ->where('anio', now()->year)
            ->whereNull('mes')
            ->first();

        $this->assertNotNull($planAnual);
        $component->assertRedirect(
            PlanIndividualResource::getUrl('create', ['plan_trabajo_id' => $planAnual->id]),
        );

        Livewire::test(CreatePlanIndividual::class, ['plan_trabajo_id' => $planAnual->id])
            ->assertSuccessful()
            ->fillForm([
                'mes' => 4,
                'anio' => now()->year,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('plan_meses', [
            'plan_trabajo_id' => $planAnual->id,
            'tipo' => PlanMes::TIPO_INDIVIDUAL,
            'mes' => 4,
            'anio' => now()->year,
        ]);
    }

    public function test_specialist_year_overview_marks_all_twelve_individual_months_as_complete(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $planAnual = PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
            'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
            'anio' => 2026,
            'mes' => null,
            'usuario_id' => $specialist->id,
            'area_id' => $area->id,
            'estado' => 'borrador',
        ]);

        foreach (range(1, 12) as $mes) {
            PlanMes::query()->create([
                'plan_trabajo_id' => $planAnual->id,
                'tipo' => PlanMes::TIPO_INDIVIDUAL,
                'mes' => $mes,
                'anio' => 2026,
                'estado' => PlanMes::ESTADO_BORRADOR,
            ]);
        }

        $this->actingAs($specialist);

        Livewire::test(VerEspecialistaPlanIndividual::class, ['usuario' => $specialist->id])
            ->assertSuccessful()
            ->assertSee('12 de 12 meses')
            ->assertSee('Año completo');
    }

    public function test_specialist_only_uses_the_individual_section_instead_of_the_area_and_annual_plans_menu(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $specialist = $this->createUserWithRole('especialista', $area);
        $otherSpecialist = $this->createUserWithRole('especialista', $area);

        $this->actingAs($specialist);

        $this->assertTrue(PlanIndividualResource::canAccess());
        $this->assertFalse(PlanTrabajoResource::canAccess());

        $this->get(PlanIndividualResource::getUrl('especialista', [
            'usuario' => $specialist->id,
        ]))->assertSuccessful();
        $this->get(PlanIndividualResource::getUrl('especialista', [
            'usuario' => $otherSpecialist->id,
        ]))->assertForbidden();
        $this->get(PlanIndividualResource::getUrl('especialista-anio', [
            'usuario' => $otherSpecialist->id,
            'anio' => 2026,
        ]))->assertForbidden();
    }

    public function test_area_filter_limits_the_specialist_table_to_the_selected_area(): void
    {
        $informatica = Area::create(['name' => 'Informática']);
        $comercial = Area::create(['name' => 'Comercial']);
        $administrator = $this->createUserWithRole('administrador');
        $itSpecialist = $this->createUserWithRole('especialista', $informatica);
        $salesSpecialist = $this->createUserWithRole('especialista', $comercial);

        $this->actingAs($administrator);

        Livewire::test(ListEspecialistasPlanIndividual::class)
            ->assertSuccessful()
            ->assertSee($itSpecialist->name)
            ->assertSee($salesSpecialist->name)
            ->set('areaId', (string) $informatica->id)
            ->assertSee($itSpecialist->name)
            ->assertDontSee($salesSpecialist->name)
            ->set('areaId', '')
            ->assertSee($salesSpecialist->name);
    }

    public function test_administrator_cannot_create_or_edit_from_the_specialist_browsing_section(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $administrator = $this->createUserWithRole('administrador');
        $administrator->givePermissionTo(Permission::query()->firstOrCreate([
            'name' => 'create_plan_trabajo',
            'guard_name' => 'web',
        ]));
        $specialist = $this->createUserWithRole('especialista', $area);

        $this->actingAs($administrator);

        Livewire::test(VerAnioPlanIndividual::class, [
            'usuario' => $specialist->id,
            'anio' => 2026,
        ])
            ->assertSuccessful()
            ->assertDontSee('Crear plan individual');

        $this->assertFalse(PlanIndividualResource::canCreate());
        $this->get(PlanIndividualResource::getUrl('create'))->assertForbidden();
    }

    public function test_activity_assignment_still_creates_the_recipient_individual_plan(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $administrator = $this->createUserWithRole('administrador');
        $specialist = $this->createUserWithRole('especialista', $area);

        $originPlan = PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'ambito' => PlanTrabajo::AMBITO_ENTIDAD,
            'anio' => 2026,
            'mes' => null,
            'usuario_id' => $administrator->id,
            'estado' => 'borrador',
        ]);

        $actividad = $originPlan->actividades()->create([
            'descripcion' => 'Actividad que se asigna al especialista',
            'fecha_inicio' => '2026-03-15',
            'nivel' => 'actividad',
        ]);

        $resultado = app(ActivityAssignmentService::class)->asignar(
            $administrator,
            $actividad,
            $specialist,
        );

        $this->assertSame('asignada_directamente', $resultado['status']);

        $planAsignado = PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_INDIVIDUAL)
            ->where('usuario_id', $specialist->id)
            ->where('anio', 2026)
            ->where('mes', 3)
            ->first();

        $this->assertNotNull($planAsignado);

        $copia = Actividad::query()
            ->where('plan_trabajo_id', $planAsignado->id)
            ->where('origen_actividad_id', $actividad->id)
            ->first();

        $this->assertNotNull($copia);
        $this->assertSame($specialist->id, $copia->responsable_id);
        $this->assertTrue($copia->solo_lectura);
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

    private function createIndividualPlan(User $user, Area $area): PlanMes
    {
        return $this->createPlanMes($user, $area, PlanTrabajo::TIPO_INDIVIDUAL, PlanMes::TIPO_INDIVIDUAL);
    }

    private function createIndividualPlanIn(User $user, Area $area, int $anio, int $mes): PlanMes
    {
        $plan = PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
            'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
            'anio' => $anio,
            'mes' => null,
            'usuario_id' => $user->id,
            'area_id' => $area->id,
            'estado' => 'borrador',
        ]);

        return PlanMes::query()->create([
            'plan_trabajo_id' => $plan->id,
            'tipo' => PlanMes::TIPO_INDIVIDUAL,
            'mes' => $mes,
            'anio' => $anio,
            'estado' => PlanMes::ESTADO_BORRADOR,
        ]);
    }

    private function createMonthlyPlan(User $user, Area $area): PlanMes
    {
        return $this->createPlanMes($user, $area, PlanTrabajo::TIPO_AREA, PlanMes::TIPO_MENSUAL);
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
