<?php

namespace Tests\Feature\Filament\Resources;

use App\Filament\Resources\PlanTrabajos\Pages\CreatePlanTrabajo;
use App\Filament\Resources\PlanTrabajos\Pages\EditPlanTrabajo;
use App\Filament\Resources\PlanTrabajos\Pages\ListPlanTrabajos;
use App\Filament\Resources\PlanTrabajos\PlanTrabajoResource;
use App\Models\Area;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlanTrabajoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_administrator_can_open_an_individual_plan_with_relation_managers(): void
    {
        $administrator = $this->createAdministrator();
        $worker = User::factory()->create();
        $plan = PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
            'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
            'anio' => 2020,
            'usuario_id' => $worker->id,
            'estado' => 'borrador',
        ]);

        $this->actingAs($administrator);

        Livewire::test(EditPlanTrabajo::class, ['record' => $plan->id])
            ->assertSuccessful();
    }

    public function test_specialist_with_administrator_role_only_sees_and_manages_their_own_individual_plans(): void
    {
        $area = Area::create(['name' => 'Informática']);
        $otherArea = Area::create(['name' => 'Comercial']);
        $permissions = collect([
            'view_any_plan_trabajo',
            'view_plan_trabajo',
            'create_plan_trabajo',
            'update_plan_trabajo',
            'delete_plan_trabajo',
        ])->map(fn (string $name): Permission => Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]));

        $roles = collect(['administrador', 'especialista'])->map(function (string $name) use ($permissions): Role {
            $role = Role::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permissions);

            return $role;
        });

        $specialist = User::factory()->create(['area_id' => $area->id]);
        $roles->each(fn (Role $role) => $specialist->assignRole($role));
        $otherSpecialist = User::factory()->create(['area_id' => $otherArea->id]);

        $ownPlan = $this->createPlan($specialist, $area, PlanTrabajo::TIPO_INDIVIDUAL);
        $otherPlan = $this->createPlan($otherSpecialist, $otherArea, PlanTrabajo::TIPO_INDIVIDUAL);
        $areaPlan = $this->createPlan($specialist, $area, PlanTrabajo::TIPO_AREA);

        $this->actingAs($specialist);

        $this->assertTrue(PlanTrabajoResource::canAccess());
        $this->assertTrue(PlanTrabajoResource::canCreate());
        $this->assertTrue(PlanTrabajoResource::canEdit($ownPlan));
        $this->assertFalse(PlanTrabajoResource::canEdit($otherPlan));
        $this->assertFalse(PlanTrabajoResource::canEdit($areaPlan));

        Livewire::test(ListPlanTrabajos::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$ownPlan])
            ->assertCanNotSeeTableRecords([$otherPlan, $areaPlan]);

        Livewire::test(CreatePlanTrabajo::class)
            ->fillForm([
                'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
                'anio' => 2026,
                'mes' => '04',
                'area_id' => $otherArea->id,
                'usuario_id' => $otherSpecialist->id,
                'estado' => 'borrador',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $createdPlan = PlanTrabajo::query()
            ->where('anio', 2026)
            ->where('usuario_id', $specialist->getKey())
            ->firstOrFail();

        $this->assertSame(PlanTrabajo::TIPO_INDIVIDUAL, $createdPlan->tipo);
        $this->assertSame((string) $specialist->getKey(), (string) $createdPlan->usuario_id);
        $this->assertSame((string) $area->getKey(), (string) $createdPlan->area_id);

        Livewire::test(EditPlanTrabajo::class, ['record' => $ownPlan->id])
            ->fillForm([
                'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
                'anio' => 2025,
                'mes' => '03',
                'area_id' => $otherArea->id,
                'usuario_id' => $otherSpecialist->id,
                'estado' => 'activo',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $ownPlan->refresh();

        $this->assertSame((string) $specialist->getKey(), (string) $ownPlan->usuario_id);
        $this->assertSame((string) $area->getKey(), (string) $ownPlan->area_id);
        $this->assertSame(PlanTrabajo::TIPO_INDIVIDUAL, $ownPlan->tipo);
    }

    private function createPlan(User $user, Area $area, string $type): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => $type,
            'ambito' => $type === PlanTrabajo::TIPO_AREA
                ? PlanTrabajo::AMBITO_AREA
                : PlanTrabajo::AMBITO_INDIVIDUAL,
            'anio' => 2025,
            'mes' => '03',
            'area_id' => $area->id,
            'usuario_id' => $user->id,
            'estado' => 'borrador',
        ]);
    }

    private function createAdministrator(): User
    {
        $permissions = collect([
            'view_any_plan_trabajo',
            'view_plan_trabajo',
            'update_plan_trabajo',
        ])->map(fn (string $name): Permission => Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ]));

        $role = Role::query()->create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permissions);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
