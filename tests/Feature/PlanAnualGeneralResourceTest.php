<?php

namespace Tests\Feature;

use App\Filament\Resources\Actividads\ActividadResource;
use App\Filament\Resources\Actividads\Pages\EditActividad;
use App\Filament\Resources\Actividads\Pages\ListActividads;
use App\Filament\Resources\PlanAnualesGenerales\Pages\EditPlanAnualGeneral;
use App\Filament\Resources\PlanAnualesGenerales\PlanAnualGeneralResource;
use App\Filament\Resources\PlanAnualesGenerales\RelationManagers\ActividadesRelationManager;
use App\Filament\Resources\PlanAnualesGenerales\RelationManagers\ObjetivosRelationManager;
use App\Filament\Resources\PlanTrabajos\PlanTrabajoResource;
use App\Models\Objetivo;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlanAnualGeneralResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_annual_general_section_lists_only_general_plans_and_preserves_other_plan_types(): void
    {
        $role = Role::query()->create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo([
            $this->permission('view_any_plan_trabajo'),
            $this->permission('create_plan_trabajo'),
            $this->permission('update_plan_trabajo'),
            $this->permission('delete_plan_trabajo'),
        ]);
        $administrator = User::factory()->create();
        $administrator->assignRole($role);
        $generalPlan = $this->createPlan(PlanTrabajo::TIPO_GENERAL, 2027, $administrator);
        $areaPlan = $this->createPlan(PlanTrabajo::TIPO_AREA, 2027, $administrator);
        $individualPlan = $this->createPlan(PlanTrabajo::TIPO_INDIVIDUAL, 2027, $administrator);

        $this->actingAs($administrator);
        $generalPlanIds = PlanAnualGeneralResource::getEloquentQuery()->orderBy('id')->pluck('id')->all();
        $otherPlanIds = PlanTrabajoResource::getEloquentQuery()->orderBy('id')->pluck('id')->all();

        $this->assertSame([$generalPlan->id], $generalPlanIds);
        $this->assertSame([$areaPlan->id, $individualPlan->id], $otherPlanIds);
        $this->assertTrue(PlanAnualGeneralResource::canAccess());
        $this->assertSame('Plan Anual RHD', PlanAnualGeneralResource::getNavigationLabel());
    }

    public function test_activities_menu_lists_only_annual_rhd_and_cannot_create_activities(): void
    {
        $role = Role::query()->create(['name' => 'administrador', 'guard_name' => 'web']);
        $role->givePermissionTo($this->permission('view_any_plan_trabajo'));
        $administrator = User::factory()->create();
        $administrator->assignRole($role);
        $generalPlan = $this->createPlan(PlanTrabajo::TIPO_GENERAL, 2027, $administrator);
        $individualPlan = $this->createPlan(PlanTrabajo::TIPO_INDIVIDUAL, 2027, $administrator);
        $generalActivity = $generalPlan->actividades()->create([
            'descripcion' => 'Actividad del RHD',
            'nivel' => 'actividad',
        ]);
        $individualPlan->actividades()->create([
            'descripcion' => 'Actividad individual',
            'nivel' => 'actividad',
        ]);

        $this->actingAs($administrator);
        $activityIds = ActividadResource::getEloquentQuery()->pluck('id')->all();

        $this->assertSame([$generalActivity->id], $activityIds);
        $this->assertFalse(ActividadResource::canCreate());
        $this->assertArrayNotHasKey('create', ActividadResource::getPages());
    }

    public function test_activities_menu_filters_the_table_by_the_selected_plan_year(): void
    {
        $role = Role::query()->create(['name' => 'administrador', 'guard_name' => 'web']);
        $role->givePermissionTo([
            $this->permission('view_any_actividad'),
            $this->permission('update_actividad'),
        ]);
        $administrator = User::factory()->create();
        $administrator->assignRole($role);

        $plan2026 = $this->createPlan(PlanTrabajo::TIPO_GENERAL, 2026, $administrator);
        $actividad2026 = $plan2026->actividades()->create([
            'descripcion' => 'Actividad del plan 2026',
            'nivel' => 'actividad',
        ]);

        $plan2027 = $this->createPlan(PlanTrabajo::TIPO_GENERAL, 2027, $administrator);
        $actividad2027 = $plan2027->actividades()->create([
            'descripcion' => 'Actividad del plan 2027',
            'nivel' => 'actividad',
        ]);

        $this->actingAs($administrator);

        Livewire::test(ListActividads::class)
            ->assertSuccessful()
            // Por defecto se muestra el plan más reciente.
            ->assertCanSeeTableRecords([$actividad2027])
            ->assertCanNotSeeTableRecords([$actividad2026])
            ->filterTable('anio', 2026)
            ->assertCanSeeTableRecords([$actividad2026])
            ->assertCanNotSeeTableRecords([$actividad2027]);
    }

    public function test_activities_menu_shows_year_and_time_and_the_edit_form_keeps_parent_number(): void
    {
        $role = Role::query()->create(['name' => 'administrador', 'guard_name' => 'web']);
        $role->givePermissionTo([
            $this->permission('view_any_plan_trabajo'),
            $this->permission('view_any_actividad'),
            $this->permission('update_actividad'),
        ]);
        $administrator = User::factory()->create();
        $administrator->assignRole($role);
        $plan = $this->createPlan(PlanTrabajo::TIPO_GENERAL, 2027, $administrator);
        $parent = $plan->actividades()->create([
            'descripcion' => 'Actividad principal',
            'numero_fuente' => '1',
            'nivel' => 'actividad',
        ]);
        $activity = $plan->actividades()->create([
            'descripcion' => 'Actividad hija',
            'numero_fuente' => '1.1',
            'nivel' => 'subactividad',
            'parent_id' => $parent->id,
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
        ]);
        $this->actingAs($administrator);

        Livewire::test(ListActividads::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$activity])
            ->assertSeeText('2027')
            ->assertSeeText('09:00 – 10:00');

        Livewire::test(EditActividad::class, ['record' => $activity->id])
            ->assertSuccessful()
            ->assertSet('data.numero_padre', '1')
            ->assertSet('data.numero_fuente', '1.1')
            ->assertSet('data.plan_anual', 'Plan Anual RHD 2027')
            ->fillForm(['descripcion' => 'Actividad hija actualizada'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('actividades', [
            'id' => $activity->id,
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Actividad hija actualizada',
        ]);
    }

    public function test_annual_plan_activity_count_excludes_chapters_and_groups_but_includes_activity_children(): void
    {
        $role = Role::query()->create(['name' => 'administrador', 'guard_name' => 'web']);
        $role->givePermissionTo($this->permission('view_any_plan_trabajo'));
        $administrator = User::factory()->create();
        $administrator->assignRole($role);
        $plan = $this->createPlan(PlanTrabajo::TIPO_GENERAL, 2027, $administrator);
        $chapter = $plan->actividades()->create([
            'descripcion' => 'Capítulo',
            'nivel' => 'capitulo',
        ]);
        $group = $plan->actividades()->create([
            'descripcion' => 'Grupo',
            'nivel' => 'grupo',
            'parent_id' => $chapter->id,
        ]);
        $activity = $plan->actividades()->create([
            'descripcion' => 'Actividad padre',
            'nivel' => 'actividad',
            'parent_id' => $group->id,
        ]);
        $plan->actividades()->create([
            'descripcion' => 'Actividad hija',
            'nivel' => 'subactividad',
            'parent_id' => $activity->id,
        ]);

        $this->actingAs($administrator);
        $count = PlanAnualGeneralResource::getEloquentQuery()
            ->whereKey($plan->id)
            ->value('actividades_count');

        $this->assertSame(2, (int) $count);
    }

    public function test_non_administrator_cannot_access_the_annual_general_section(): void
    {
        $role = Role::query()->create([
            'name' => 'director',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($this->permission('view_any_plan_trabajo'));
        $director = User::factory()->create();
        $director->assignRole($role);

        $this->actingAs($director);

        $this->assertFalse(PlanAnualGeneralResource::canAccess());
        $this->assertSame([], PlanAnualGeneralResource::getEloquentQuery()->pluck('id')->all());
    }

    public function test_edit_page_renders_the_activity_tree_and_its_occurrences(): void
    {
        $role = Role::query()->create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo([
            $this->permission('view_any_plan_trabajo'),
            $this->permission('update_plan_trabajo'),
        ]);
        $administrator = User::factory()->create();
        $administrator->assignRole($role);
        $plan = $this->createPlan(PlanTrabajo::TIPO_GENERAL, 2027, $administrator);
        $chapter = $plan->actividades()->create([
            'descripcion' => 'I. TRABAJO POLÍTICO',
            'estado' => 'pendiente',
            'nivel' => 'capitulo',
            'orden' => 1,
        ]);
        $activity = $plan->actividades()->create([
            'descripcion' => 'Reunión del Comité UJC',
            'estado' => 'pendiente',
            'nivel' => 'actividad',
            'parent_id' => $chapter->id,
            'orden' => 1,
        ]);
        $activity->ocurrencias()->create([
            'fecha_inicio' => '2027-03-10',
            'fecha_fin' => '2027-03-11',
            'hora_inicio' => '09:00',
            'hora_fin' => '11:00',
            'lugar' => 'MaryTierra',
        ]);
        $this->actingAs($administrator);

        Livewire::test(EditPlanAnualGeneral::class, ['record' => $plan->getKey()])
            ->assertSuccessful();

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->assertSuccessful()
            ->assertSeeText('I. TRABAJO POLÍTICO')
            ->assertSeeText('Reunión del Comité UJC')
            ->assertSeeText('Hora')
            ->assertSeeText('09:00 – 11:00')
            ->assertSeeTextInOrder(['10', '-11']);
    }

    public function test_editing_an_activity_converts_tags_to_and_from_the_comma_separated_columns(): void
    {
        $role = Role::query()->create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo([
            $this->permission('view_any_plan_trabajo'),
            $this->permission('update_plan_trabajo'),
        ]);
        $administrator = User::factory()->create();
        $administrator->assignRole($role);
        $plan = $this->createPlan(PlanTrabajo::TIPO_GENERAL, 2027, $administrator);
        $activity = $plan->actividades()->create([
            'descripcion' => 'Reunión del Comité UJC',
            'estado' => 'pendiente',
            'nivel' => 'actividad',
            'orden' => 1,
            'dirige' => 'Ana López, Luis Pérez',
            'participantes' => 'Comité UJC',
        ]);
        $activity->ocurrencias()->create([
            'fecha_inicio' => '2027-03-10',
            'fecha_fin' => '2027-03-11',
        ]);
        $this->actingAs($administrator);

        // Montar el formulario de edición hidrata el string separado por
        // comas como lista de etiquetas (el error original era de tipos).
        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->mountTableAction('edit', $activity)
            ->assertSet('mountedActions.0.data.dirige', ['Ana López', 'Luis Pérez'])
            ->assertSet('mountedActions.0.data.participantes', ['Comité UJC'])
            // Al guardar, las etiquetas vuelven a guardarse como texto.
            ->set('mountedActions.0.data.dirige', ['Ana López', 'Marta Ruiz'])
            ->callMountedTableAction();

        $activity->refresh();
        $this->assertSame('Ana López, Marta Ruiz', $activity->dirige);
        $this->assertSame('Comité UJC', $activity->participantes);
        $this->assertSame(1, $activity->ocurrencias()->count());
    }

    public function test_relation_manager_creates_objectives_with_multiple_indicators_and_simple_tasks(): void
    {
        $role = Role::query()->create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo([
            $this->permission('view_any_plan_trabajo'),
            $this->permission('update_plan_trabajo'),
        ]);
        $administrator = User::factory()->create();
        $administrator->assignRole($role);
        $plan = $this->createPlan(PlanTrabajo::TIPO_GENERAL, 2027, $administrator);
        $this->actingAs($administrator);

        Livewire::test(ObjetivosRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->callTableAction('create', data: [
                'tipo' => Objetivo::TIPO_OBJETIVO,
                'descripcion' => 'Objetivo con varios indicadores',
                'lineamiento' => 'Lineamiento del objetivo',
                'indicadores' => [
                    ['indicador' => 'Disponibilidad', 'um' => '%', 'meta' => '95'],
                    ['indicador' => 'Incidentes resueltos', 'um' => 'Unidades', 'meta' => '40'],
                ],
            ])
            ->callTableAction('create', data: [
                'tipo' => Objetivo::TIPO_TAREA,
                'descripcion' => 'Tarea sin indicadores',
                'lineamiento' => 'Lineamiento de la tarea',
            ])
            ->assertHasNoTableActionErrors();

        $objective = $plan->objetivos()
            ->where('descripcion', 'Objetivo con varios indicadores')
            ->firstOrFail();
        $task = $plan->objetivos()
            ->where('descripcion', 'Tarea sin indicadores')
            ->firstOrFail();

        $this->assertSame(Objetivo::TIPO_OBJETIVO, $objective->tipo);
        $this->assertSame('Lineamiento del objetivo', $objective->lineamiento);
        $this->assertCount(2, $objective->indicadores);
        $this->assertSame('Disponibilidad', $objective->indicadores[0]->indicador);
        $this->assertSame('%', $objective->indicadores[0]->um);
        $this->assertSame('95', $objective->indicadores[0]->meta);
        $this->assertSame('40', $objective->indicadores[1]->meta);

        $this->assertSame(Objetivo::TIPO_TAREA, $task->tipo);
        $this->assertSame('Lineamiento de la tarea', $task->lineamiento);
        $this->assertCount(0, $task->indicadores);
    }

    private function permission(string $name): Permission
    {
        return Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    private function createPlan(string $type, int $year, User $user): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => $type,
            'anio' => $year,
            'mes' => null,
            'usuario_id' => $user->id,
            'area_id' => null,
            'estado' => 'borrador',
        ]);
    }
}
