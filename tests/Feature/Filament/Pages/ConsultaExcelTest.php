<?php

namespace Tests\Feature\Filament\Pages;

use App\Filament\Resources\ActividadCandidatas\ActividadCandidataResource;
use App\Filament\Resources\DocumentoPlanificacions\DocumentoPlanificacionResource;
use App\Filament\Resources\PlanAnualesGenerales\Pages\ConsultaExcelPlan;
use App\Filament\Resources\PlanAnualesGenerales\Pages\EditPlanAnualGeneral;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ConsultaExcelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_administrators_can_open_the_excel_consulta_for_an_annual_general_plan(): void
    {
        $administrator = $this->createUserWithRole('administrador');
        $plan = $this->createPlan($administrator);
        $this->seedStructure();

        $this->actingAs($administrator);

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->assertSuccessful()
            ->assertSeeText('El libro completo se procesa en este navegador.')
            ->assertSeeText('La fila original completa queda vinculada a cada actividad incorporada.')
            ->assertSeeText('se incorpora su actividad padre necesaria.')
            ->assertSeeText('las exportaciones incluyen la fila original completa');

        Livewire::test(EditPlanAnualGeneral::class, ['record' => $plan->getKey()])
            ->assertSuccessful()
            ->assertSee('Consultar Excel');
    }

    public function test_non_administrators_cannot_open_the_plan_excel_consulta(): void
    {
        $specialist = $this->createUserWithRole('especialista');
        $plan = $this->createPlan(User::factory()->create());

        $this->actingAs($specialist);

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->assertNotFound();
    }

    public function test_document_and_candidate_resources_are_hidden_from_the_navigation(): void
    {
        $this->assertFalse(DocumentoPlanificacionResource::shouldRegisterNavigation());
        $this->assertFalse(ActividadCandidataResource::shouldRegisterNavigation());
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        if ($roleName === 'administrador') {
            foreach (['view_any_plan_trabajo', 'update_plan_trabajo'] as $permissionName) {
                $permission = Permission::query()->firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                ]);
                $role->givePermissionTo($permission);
            }
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createPlan(User $owner): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'ambito' => PlanTrabajo::AMBITO_ENTIDAD,
            'anio' => 2027,
            'mes' => null,
            'usuario_id' => $owner->id,
            'area_id' => null,
            'estado' => 'borrador',
        ]);
    }

    private function seedStructure(): void
    {
        $chapter = EstructuraPlanAnualNodo::query()->create([
            'nivel' => EstructuraPlanAnualNodo::NIVEL_CAPITULO,
            'nombre' => 'I. TRABAJO POLÍTICO',
            'clave' => sha1('capitulo'),
            'orden' => 1,
            'ruta' => 'trabajo-politico',
            'activo' => true,
        ]);

        EstructuraPlanAnualNodo::query()->create([
            'parent_id' => $chapter->id,
            'nivel' => EstructuraPlanAnualNodo::NIVEL_GRUPO,
            'nombre' => 'UJC',
            'clave' => sha1('grupo-ujc'),
            'orden' => 1,
            'ruta' => 'trabajo-politico/ujc',
            'activo' => true,
        ]);
    }
}
