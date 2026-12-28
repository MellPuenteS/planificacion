<?php

namespace Tests\Feature\Commands;

use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportMonthlyPlanCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_a_docx_file_given_by_path(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->artisan('planificacion:importar-plan-mensual', [
            'documento' => base_path('tests/Fixtures/pi_2020_para_pruebas.docx'),
            '--usuario' => $user->id,
        ])
            ->expectsOutputToContain('Plan mensual 01/2020 importado')
            ->assertSuccessful();

        $plan = PlanTrabajo::query()->where('usuario_id', $user->id)->firstOrFail();

        $this->assertSame(2020, $plan->anio);
        $this->assertSame(PlanTrabajo::TIPO_INDIVIDUAL, $plan->tipo);
        $this->assertSame(PlanTrabajo::AMBITO_INDIVIDUAL, $plan->ambito);

        $planMes = PlanMes::query()->where('plan_trabajo_id', $plan->id)->firstOrFail();

        $this->assertSame(1, $planMes->mes);
        $this->assertSame('Juaniquito Perez', $planMes->aprobado_por);
        $this->assertSame(3, $planMes->objetivos()->count());
        $this->assertGreaterThan(0, PlanItem::query()->where('plan_mes_id', $planMes->id)->count());
    }
}
