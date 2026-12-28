<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\PlanTrabajo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlanTrabajoVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_director_sees_their_area_plans_and_their_own_individual_plans(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $otraArea = Area::create(['name' => 'Finanzas']);
        $director = $this->createUserWithRole('director', $area);
        $planDelArea = $this->createPlan(PlanTrabajo::TIPO_AREA, $director, $area);
        $planDeOtraArea = $this->createPlan(PlanTrabajo::TIPO_AREA, $director, $otraArea);
        $planIndividual = $this->createPlan(PlanTrabajo::TIPO_INDIVIDUAL, $director, $area);

        $visiblePlanIds = PlanTrabajo::query()
            ->visibleTo($director)
            ->pluck('id')
            ->all();

        sort($visiblePlanIds);
        $expected = [$planDelArea->id, $planIndividual->id];
        sort($expected);

        $this->assertSame($expected, $visiblePlanIds);
    }

    public function test_specialist_only_sees_their_own_individual_plans(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $especialista = $this->createUserWithRole('especialista', $area);
        $otroEspecialista = $this->createUserWithRole('especialista', $area);
        $planPropio = $this->createPlan(PlanTrabajo::TIPO_INDIVIDUAL, $especialista, $area);
        $planAjeno = $this->createPlan(PlanTrabajo::TIPO_INDIVIDUAL, $otroEspecialista, $area);
        $planMensual = $this->createPlan(PlanTrabajo::TIPO_AREA, $especialista, $area);

        $visiblePlanIds = PlanTrabajo::query()
            ->visibleTo($especialista)
            ->pluck('id')
            ->all();

        $this->assertSame([$planPropio->id], $visiblePlanIds);
    }

    public function test_administrator_can_see_plans_across_areas(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $otraArea = Area::create(['name' => 'Finanzas']);
        $administrador = $this->createUserWithRole('administrador', null);
        $planArea = $this->createPlan(PlanTrabajo::TIPO_AREA, $administrador, $area);
        $planIndividual = $this->createPlan(PlanTrabajo::TIPO_INDIVIDUAL, $administrador, $otraArea);

        $visiblePlanIds = PlanTrabajo::query()
            ->visibleTo($administrador)
            ->pluck('id')
            ->all();

        sort($visiblePlanIds);
        $expectedPlanIds = [$planArea->id, $planIndividual->id];
        sort($expectedPlanIds);

        $this->assertSame($expectedPlanIds, $visiblePlanIds);
    }

    public function test_area_options_show_the_hierarchy_and_exclude_descendants_as_parents(): void
    {
        $parent = Area::create(['name' => 'Dirección']);
        $child = Area::create(['name' => 'Comercial', 'parent_id' => $parent->id]);
        $grandchild = Area::create(['name' => 'Ventas', 'parent_id' => $child->id]);

        $options = Area::options($parent);

        $this->assertSame('Dirección / Comercial / Ventas', Area::options()[$grandchild->id]);
        $this->assertArrayNotHasKey($parent->id, $options);
        $this->assertArrayNotHasKey($child->id, $options);
        $this->assertArrayNotHasKey($grandchild->id, $options);
    }

    private function createUserWithRole(string $roleName, ?Area $area): User
    {
        $role = Role::firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create(['area_id' => $area?->id]);
        $user->assignRole($role);

        return $user;
    }

    private function createPlan(string $tipo, User $user, Area $area): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => $tipo,
            'anio' => 2026,
            'mes' => '11',
            'usuario_id' => $user->id,
            'area_id' => $area->id,
            'estado' => 'borrador',
        ]);
    }
}
