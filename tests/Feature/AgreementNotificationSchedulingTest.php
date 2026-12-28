<?php

namespace Tests\Feature;

use App\Filament\Resources\Notificacions\NotificacionResource;
use App\Models\Acuerdo;
use App\Models\Area;
use App\Models\ConsejoDireccion;
use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AgreementNotificationSchedulingTest extends TestCase
{
    use RefreshDatabase;

    public function test_agreement_schedules_panel_alerts_for_director_and_specialist_in_its_area(): void
    {
        $this->travelTo('2026-03-01 09:00:00');
        $this->createRole('director');
        $this->createRole('especialista');
        $area = Area::create(['name' => 'Comercial']);
        $otraArea = Area::create(['name' => 'Finanzas']);
        $director = $this->createUserWithRole('director', $area);
        $especialista = $this->createUserWithRole('especialista', $area);
        $this->createUserWithRole('director', $otraArea);
        $consejo = ConsejoDireccion::query()->create([
            'fecha_hora' => now()->addDays(14),
            'lugar' => 'Sala principal',
            'estado' => 'programado',
        ]);

        $acuerdo = Acuerdo::query()->create([
            'consejo_direccion_id' => $consejo->id,
            'area_id' => $area->id,
            'descripcion' => 'Revisar el plan de trabajo',
            'estado' => 'pendiente',
        ]);

        $this->assertDatabaseCount('notificaciones', 10);
        $this->assertDatabaseHas('notificaciones', [
            'acuerdo_id' => $acuerdo->id,
            'usuario_id' => $director->id,
            'tipo_alerta' => 'recordatorio_7_dias',
            'fecha_envio' => '2026-03-08 09:00:00',
            'canal' => 'panel',
        ]);
        $this->assertDatabaseHas('notificaciones', [
            'acuerdo_id' => $acuerdo->id,
            'usuario_id' => $especialista->id,
            'tipo_alerta' => 'recordatorio_2_horas',
            'fecha_envio' => '2026-03-15 07:00:00',
            'canal' => 'panel',
        ]);
        $this->assertDatabaseMissing('notificaciones', [
            'acuerdo_id' => $acuerdo->id,
            'usuario_id' => User::query()->where('area_id', $otraArea->id)->value('id'),
        ]);
    }

    public function test_changing_the_council_date_reschedules_pending_alerts(): void
    {
        $this->travelTo('2026-03-01 09:00:00');
        $this->createRole('director');
        $this->createRole('especialista');
        $area = Area::create(['name' => 'Comercial']);
        $director = $this->createUserWithRole('director', $area);
        $consejo = ConsejoDireccion::query()->create([
            'fecha_hora' => now()->addDays(14),
            'lugar' => 'Sala principal',
            'estado' => 'programado',
        ]);
        $acuerdo = Acuerdo::query()->create([
            'consejo_direccion_id' => $consejo->id,
            'area_id' => $area->id,
            'descripcion' => 'Revisar el plan de trabajo',
            'estado' => 'pendiente',
        ]);

        $consejo->update(['fecha_hora' => now()->addDays(2)]);

        $this->assertDatabaseCount('notificaciones', 3);
        $this->assertDatabaseHas('notificaciones', [
            'acuerdo_id' => $acuerdo->id,
            'usuario_id' => $director->id,
            'tipo_alerta' => 'recordatorio_1_dia',
            'fecha_envio' => '2026-03-02 09:00:00',
        ]);
        $this->assertDatabaseMissing('notificaciones', [
            'acuerdo_id' => $acuerdo->id,
            'usuario_id' => $director->id,
            'tipo_alerta' => 'recordatorio_7_dias',
        ]);
    }

    public function test_users_only_see_their_own_due_panel_notifications(): void
    {
        $this->travelTo('2026-03-01 09:00:00');
        $this->createRole('especialista');
        $area = Area::create(['name' => 'Comercial']);
        $especialista = $this->createUserWithRole('especialista', $area);
        $otroEspecialista = $this->createUserWithRole('especialista', $area);
        $consejo = ConsejoDireccion::query()->create([
            'fecha_hora' => now()->addDays(14),
            'lugar' => 'Sala principal',
            'estado' => 'programado',
        ]);
        $acuerdo = Acuerdo::withoutEvents(fn (): Acuerdo => Acuerdo::query()->create([
            'consejo_direccion_id' => $consejo->id,
            'area_id' => $area->id,
            'descripcion' => 'Revisar el plan de trabajo',
            'estado' => 'pendiente',
        ]));
        $notificacionVisible = $this->createNotification($especialista, $consejo, $acuerdo, now()->subMinute());
        $this->createNotification($especialista, $consejo, $acuerdo, now()->addHour());
        $this->createNotification($otroEspecialista, $consejo, $acuerdo, now()->subMinute());

        $this->actingAs($especialista);

        $visibleNotificationIds = NotificacionResource::getEloquentQuery()
            ->pluck('id')
            ->all();

        $this->assertSame([$notificacionVisible->id], $visibleNotificationIds);
    }

    private function createRole(string $roleName): Role
    {
        return Role::firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
    }

    private function createUserWithRole(string $roleName, Area $area): User
    {
        $user = User::factory()->create(['area_id' => $area->id]);
        $user->assignRole($this->createRole($roleName));

        return $user;
    }

    private function createNotification(
        User $user,
        ConsejoDireccion $consejo,
        Acuerdo $acuerdo,
        mixed $fechaEnvio,
    ): Notificacion {
        return Notificacion::query()->create([
            'consejo_direccion_id' => $consejo->id,
            'acuerdo_id' => $acuerdo->id,
            'usuario_id' => $user->id,
            'tipo_alerta' => 'recordatorio_7_dias',
            'fecha_envio' => $fechaEnvio,
            'canal' => 'panel',
            'estado' => 'pendiente',
            'mensaje' => 'Recordatorio de prueba',
        ]);
    }
}
