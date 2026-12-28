<?php

namespace Tests\Feature\Services;

use App\Models\Actividad;
use App\Models\ActividadOcurrencia;
use App\Models\PlanTrabajo;
use App\Models\Puntualizacion;
use App\Models\User;
use App\Services\GeneratePuntualizacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeneratePuntualizacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_copies_the_activities_that_fall_in_the_selected_month(): void
    {
        $plan = $this->planAnual();
        $puntualizacion = $this->puntualizacion($plan, 11);

        $noviembre = $this->actividad($plan, 'Reunión del comité', '2026-11-10', '09:00', 'Salón de actos');
        $this->actividad($plan, 'Balance del año', '2026-12-15', '10:00', 'Despacho');
        Actividad::query()->create([
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Actividad sin fecha',
        ]);

        $creadas = app(GeneratePuntualizacion::class)->generar($puntualizacion);

        $this->assertSame(1, $creadas);

        $items = $puntualizacion->items()->get();

        $this->assertCount(1, $items);

        $item = $items->first();

        $this->assertSame($noviembre->id, $item->actividad_id);
        $this->assertSame('Reunión del comité', $item->descripcion);
        $this->assertSame('2026-11-10', $item->fecha_planificada?->toDateString());
        $this->assertSame('09:00', substr((string) $item->hora_planificada, 0, 5));
        $this->assertSame('Salón de actos', $item->lugar_planificado);
        $this->assertSame('Jefe de área', $item->dirigente);
        $this->assertNull($item->modificacion);
    }

    public function test_it_does_not_duplicate_activities_already_in_the_model(): void
    {
        $plan = $this->planAnual();
        $puntualizacion = $this->puntualizacion($plan, 11);

        $this->actividad($plan, 'Reunión del comité', '2026-11-10');

        $service = app(GeneratePuntualizacion::class);

        $this->assertSame(1, $service->generar($puntualizacion));
        $this->assertSame(0, $service->generar($puntualizacion));
        $this->assertSame(1, $puntualizacion->items()->count());
    }

    public function test_it_uses_the_general_plan_of_the_year_when_the_model_has_no_plan(): void
    {
        $plan = $this->planAnual();

        $this->actividad($plan, 'Matutino especial', '2026-11-20');

        $puntualizacion = Puntualizacion::query()->create([
            'plan_trabajo_id' => null,
            'anio' => 2026,
            'mes' => 11,
            'estado' => Puntualizacion::ESTADO_BORRADOR,
        ]);

        $creadas = app(GeneratePuntualizacion::class)->generar($puntualizacion);

        $this->assertSame(1, $creadas);
        $this->assertSame('Matutino especial', $puntualizacion->items()->value('descripcion'));
    }

    public function test_it_returns_zero_when_there_is_no_general_plan(): void
    {
        $puntualizacion = Puntualizacion::query()->create([
            'plan_trabajo_id' => null,
            'anio' => 2026,
            'mes' => 11,
            'estado' => Puntualizacion::ESTADO_BORRADOR,
        ]);

        $this->assertSame(0, app(GeneratePuntualizacion::class)->generar($puntualizacion));
        $this->assertSame(0, $puntualizacion->items()->count());
    }

    private function planAnual(): PlanTrabajo
    {
        $user = User::factory()->create();

        return PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'ambito' => PlanTrabajo::AMBITO_ENTIDAD,
            'anio' => 2026,
            'usuario_id' => $user->id,
            'estado' => 'borrador',
        ]);
    }

    private function puntualizacion(PlanTrabajo $plan, int $mes): Puntualizacion
    {
        return Puntualizacion::query()->create([
            'plan_trabajo_id' => $plan->id,
            'anio' => $plan->anio,
            'mes' => $mes,
            'estado' => Puntualizacion::ESTADO_BORRADOR,
        ]);
    }

    private function actividad(
        PlanTrabajo $plan,
        string $descripcion,
        string $fecha,
        ?string $hora = null,
        ?string $lugar = null,
    ): Actividad {
        $actividad = Actividad::query()->create([
            'plan_trabajo_id' => $plan->id,
            'descripcion' => $descripcion,
            'capitulo' => 'I. PLAN DE TRABAJO',
            'numero_fuente' => '1',
            'dirige' => 'Jefe de área',
            'participantes' => 'Dirección, UJC',
        ]);

        ActividadOcurrencia::query()->create([
            'actividad_id' => $actividad->id,
            'fecha_inicio' => $fecha,
            'hora_inicio' => $hora,
            'lugar' => $lugar,
        ]);

        return $actividad;
    }
}
