<?php

namespace Tests\Feature\Filament;

use App\Filament\Widgets\QuickAccess;
use App\Models\Actividad;
use App\Models\ActividadOcurrencia;
use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\DashboardMetrics;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        CarbonImmutable::setTestNow('2026-11-15 10:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_administrator_sees_the_new_dashboard_sections(): void
    {
        $administrator = $this->createUserWithRole('administrador');

        $this->actingAs($administrator);

        Livewire::test(Dashboard::class)
            ->assertSuccessful()
            ->assertSee('Accesos directos')
            ->assertSee('Actividades por mes')
            ->assertSee('Planes por tipo')
            ->assertSee('Cumplimiento del mes')
            ->assertDontSee('GitHub');
    }

    public function test_specialist_only_sees_the_shortcuts_available_to_their_role(): void
    {
        $specialist = $this->createUserWithRole('especialista');

        $this->actingAs($specialist);

        Livewire::test(QuickAccess::class)
            ->assertSuccessful()
            ->assertSee('Mis planes individuales')
            ->assertDontSee('Planes de trabajo')
            ->assertSee('Calendario semanal')
            ->assertDontSee('Usuarios')
            ->assertDontSee('Áreas');
    }

    public function test_metrics_respect_plan_visibility_and_month_compliance(): void
    {
        $administrator = $this->createUserWithRole('administrador');

        $plan = PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'ambito' => PlanTrabajo::AMBITO_ENTIDAD,
            'anio' => 2026,
            'usuario_id' => $administrator->id,
            'estado' => 'borrador',
        ]);

        $conOcurrencias = Actividad::query()->create([
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Actividad con ocurrencias',
        ]);
        ActividadOcurrencia::query()->create([
            'actividad_id' => $conOcurrencias->id,
            'fecha_inicio' => '2026-03-10',
        ]);
        ActividadOcurrencia::query()->create([
            'actividad_id' => $conOcurrencias->id,
            'fecha_inicio' => '2026-11-05',
        ]);

        Actividad::query()->create([
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Actividad solo con fecha de inicio',
            'fecha_inicio' => '2026-07-01',
        ]);

        $planMes = PlanMes::query()->create([
            'plan_trabajo_id' => $plan->id,
            'tipo' => PlanMes::TIPO_MENSUAL,
            'mes' => 11,
            'estado' => PlanMes::ESTADO_BORRADOR,
        ]);

        $planMes->items()->createMany([
            ['fecha' => '2026-11-02', 'descripcion' => 'Cumplida', 'estado' => PlanItem::ESTADO_CUMPLIDA],
            ['fecha' => '2026-11-03', 'descripcion' => 'Incumplida', 'estado' => PlanItem::ESTADO_INCUMPLIDA],
            ['fecha' => '2026-11-04', 'descripcion' => 'Pendiente', 'estado' => PlanItem::ESTADO_PENDIENTE],
            ['fecha' => '2026-11-05', 'descripcion' => 'Extraplan', 'estado' => PlanItem::ESTADO_CUMPLIDA, 'es_nueva' => true],
        ]);

        $metrics = app(DashboardMetrics::class);

        $resumen = $metrics->resumen($administrator);

        $this->assertSame(1, $resumen['planes']);
        $this->assertSame(2, $resumen['actividades']);
        $this->assertSame(4, $resumen['tareas_mes']);
        $this->assertSame(3, $resumen['planificadas']);
        $this->assertSame(1, $resumen['cumplidas']);
        $this->assertSame(1, $resumen['pendientes']);
        $this->assertSame(1, $resumen['nuevas']);
        $this->assertSame(33.3, $resumen['porcentaje']);

        $porMes = $metrics->actividadesPorMes($administrator, 2026);

        $this->assertSame(1, $porMes[3]);
        $this->assertSame(1, $porMes[7]);
        $this->assertSame(1, $porMes[11]);
        $this->assertSame(0, $porMes[1]);

        $this->assertSame(1, $metrics->planesPorTipo($administrator)['Plan Anual RHD']);
        $this->assertSame(2, $metrics->cumplimientoMes($administrator)[PlanItem::ESTADO_CUMPLIDA]);
    }

    public function test_metrics_are_empty_for_a_user_without_visible_plans(): void
    {
        $specialist = $this->createUserWithRole('especialista');

        $resumen = app(DashboardMetrics::class)->resumen($specialist);

        $this->assertSame(0, $resumen['planes']);
        $this->assertSame(0, $resumen['actividades']);
        $this->assertSame(0.0, $resumen['porcentaje']);
        $this->assertSame([], array_filter(app(DashboardMetrics::class)->cumplimientoMes($specialist)));
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo([
            $this->permission('view_any_plan_trabajo'),
            $this->permission('view_any_actividad'),
        ]);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function permission(string $name): Permission
    {
        return Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }
}
