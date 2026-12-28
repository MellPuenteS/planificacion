<?php

namespace Tests\Feature\Filament\Pages;

use App\Filament\Resources\PlanIndividuals\Pages\CalendarioPlanIndividual;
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

class CalendarioPlanMensualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_monthly_calendar_renders_and_opens_the_selected_day(): void
    {
        $specialist = $this->createSpecialist();
        $planMes = $this->createMonthlyPlan($specialist);

        $planMes->items()->create([
            'fecha' => '2026-11-18',
            'hora_inicio' => '14:00',
            'hora_fin' => '15:00',
            'descripcion' => 'Cita del plan mensual',
            'lugar' => 'Sala de reuniones',
            'estado' => PlanItem::ESTADO_PENDIENTE,
        ]);

        $this->actingAs($specialist);

        Livewire::test(CalendarioPlanIndividual::class, ['record' => $planMes->id])
            ->assertSuccessful()
            ->assertSee('Noviembre')
            ->assertSee('Cita del plan mensual')
            ->call('seleccionarDia', '2026-11-18')
            ->assertSet('fechaSeleccionada', '2026-11-18')
            ->assertSee('18/11')
            ->assertSee('14:00')
            ->assertSee('Sala de reuniones');
    }

    private function createSpecialist(): User
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'view_any_plan_trabajo',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->firstOrCreate([
            'name' => 'especialista',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createMonthlyPlan(User $user): PlanMes
    {
        $plan = PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
            'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
            'anio' => 2026,
            'mes' => null,
            'usuario_id' => $user->id,
            'estado' => 'borrador',
        ]);

        return PlanMes::query()->create([
            'plan_trabajo_id' => $plan->id,
            'tipo' => PlanMes::TIPO_INDIVIDUAL,
            'mes' => 11,
            'estado' => PlanMes::ESTADO_BORRADOR,
        ]);
    }
}
