<?php

namespace Tests\Feature\Filament\Pages;

use App\Filament\Pages\CalendarioSemanal;
use App\Models\Actividad;
use App\Models\ActividadOcurrencia;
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

class CalendarioSemanalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_specialist_sees_their_activities_and_monthly_items_for_the_week(): void
    {
        $specialist = $this->createSpecialist();
        $plan = $this->createIndividualPlan($specialist);

        $activity = Actividad::query()->create([
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Actividad de la semana',
            'fecha_inicio' => '2026-11-16',
            'fecha_fin' => '2026-11-16',
            'estado' => 'pendiente',
        ]);
        ActividadOcurrencia::query()->create([
            'actividad_id' => $activity->id,
            'fecha_inicio' => '2026-11-16',
            'hora_inicio' => '09:00',
            'hora_fin' => '10:30',
        ]);

        $planMes = PlanMes::query()->create([
            'plan_trabajo_id' => $plan->id,
            'mes' => 11,
            'estado' => PlanMes::ESTADO_BORRADOR,
        ]);
        PlanItem::query()->create([
            'plan_mes_id' => $planMes->id,
            'fecha' => '2026-11-18',
            'hora_inicio' => '14:00',
            'descripcion' => 'Cita del plan mensual',
            'estado' => PlanItem::ESTADO_PENDIENTE,
        ]);

        $this->actingAs($specialist);

        Livewire::test(CalendarioSemanal::class)
            ->set('semana', '2026-11-16')
            ->assertSuccessful()
            ->assertSee('Actividad de la semana')
            ->assertSee('Cita del plan mensual')
            ->assertSee('09:00')
            ->assertSee('14:00');
    }

    public function test_specialist_does_not_see_another_specialists_activities(): void
    {
        $specialist = $this->createSpecialist();
        $otherSpecialist = $this->createSpecialist();

        $ownPlan = $this->createIndividualPlan($specialist);
        $otherPlan = $this->createIndividualPlan($otherSpecialist);

        $this->createActivity($ownPlan, 'Actividad propia', '2026-11-17');
        $this->createActivity($otherPlan, 'Actividad ajena', '2026-11-17');

        $this->actingAs($specialist);

        Livewire::test(CalendarioSemanal::class)
            ->set('semana', '2026-11-16')
            ->assertSuccessful()
            ->assertSee('Actividad propia')
            ->assertDontSee('Actividad ajena');
    }

    private function createSpecialist(): User
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'view_any_actividad',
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

    private function createIndividualPlan(User $user): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
            'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
            'anio' => 2026,
            'mes' => null,
            'usuario_id' => $user->id,
            'estado' => 'borrador',
        ]);
    }

    private function createActivity(PlanTrabajo $plan, string $description, string $date): Actividad
    {
        $activity = Actividad::query()->create([
            'plan_trabajo_id' => $plan->id,
            'descripcion' => $description,
            'fecha_inicio' => $date,
            'fecha_fin' => $date,
            'estado' => 'pendiente',
        ]);

        ActividadOcurrencia::query()->create([
            'actividad_id' => $activity->id,
            'fecha_inicio' => $date,
            'hora_inicio' => '08:00',
        ]);

        return $activity;
    }
}
