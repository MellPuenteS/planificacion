<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\ActividadCandidatas\Pages\ListActividadCandidatas;
use App\Filament\Resources\PlanAnualesGenerales\Pages\EditPlanAnualGeneral;
use App\Filament\Resources\PlanAnualesGenerales\RelationManagers\ActividadesRelationManager;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\CommaSeparatedTableSearch;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommaSeparatedTableSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_terms_are_split_by_commas_and_semicolons(): void
    {
        $this->assertSame(
            ['refineria hermanos diaz', 'cupet'],
            CommaSeparatedTableSearch::terms('refineria hermanos diaz, cupet'),
        );

        $this->assertSame(
            ['refineria', 'cupet', 'une'],
            CommaSeparatedTableSearch::terms(' refineria; cupet , une '),
        );

        $this->assertSame(
            ['refineria hermanos diaz'],
            CommaSeparatedTableSearch::terms("  refineria   hermanos \t diaz  "),
        );

        $this->assertSame([], CommaSeparatedTableSearch::terms(' , ; '));
    }

    public function test_searching_comma_separated_terms_returns_rows_matching_any_of_them(): void
    {
        $administrator = $this->administrator();
        $plan = $this->generalPlan($administrator);

        $refinery = $plan->actividades()->create([
            'descripcion' => 'Refinería Hermanos Díaz.',
            'nivel' => 'actividad',
            'estado' => 'pendiente',
            'orden' => 1,
        ]);
        $cupet = $plan->actividades()->create([
            'descripcion' => 'Contrato con CUPET para el combustible.',
            'nivel' => 'actividad',
            'estado' => 'pendiente',
            'orden' => 2,
        ]);
        $other = $plan->actividades()->create([
            'descripcion' => 'Reunión del Comité Central.',
            'nivel' => 'actividad',
            'estado' => 'pendiente',
            'orden' => 3,
        ]);

        $this->actingAs($administrator);

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->searchTable('refineria hermanos diaz, cupet')
            ->assertCanSeeTableRecords([$refinery, $cupet])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_searching_ignores_accents_and_case(): void
    {
        $administrator = $this->administrator();
        $plan = $this->generalPlan($administrator);

        $refinery = $plan->actividades()->create([
            'descripcion' => 'Refinería Hermanos Díaz.',
            'nivel' => 'actividad',
            'estado' => 'pendiente',
            'orden' => 1,
        ]);
        $other = $plan->actividades()->create([
            'descripcion' => 'Reunión del Comité Central.',
            'nivel' => 'actividad',
            'estado' => 'pendiente',
            'orden' => 2,
        ]);

        $this->actingAs($administrator);

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->searchTable('REFINERIA')
            ->assertCanSeeTableRecords([$refinery])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_a_term_is_searched_as_a_contiguous_phrase(): void
    {
        $administrator = $this->administrator();
        $plan = $this->generalPlan($administrator);

        $phrase = $plan->actividades()->create([
            'descripcion' => 'Refinería Hermanos Díaz.',
            'nivel' => 'actividad',
            'estado' => 'pendiente',
            'orden' => 1,
        ]);
        $separated = $plan->actividades()->create([
            'descripcion' => 'Refinería de Petróleo Hermanos Díaz.',
            'nivel' => 'actividad',
            'estado' => 'pendiente',
            'orden' => 2,
        ]);

        $this->actingAs($administrator);

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->searchTable('refineria hermanos diaz')
            ->assertCanSeeTableRecords([$phrase])
            ->assertCanNotSeeTableRecords([$separated]);
    }

    public function test_candidate_search_also_matches_relationship_columns(): void
    {
        $administrator = $this->administrator([
            'view_any_actividad_candidata',
        ]);

        $refineryDocument = $this->document($administrator, 'Refinería Hermanos Díaz');
        $refinery = $this->candidate($refineryDocument, 'Mantenimiento de equipos');

        $cupetDocument = $this->document($administrator, 'Plan de comercialización');
        $cupet = $this->candidate($cupetDocument, 'Visita a CUPET');

        $otherDocument = $this->document($administrator, 'Plan interno');
        $other = $this->candidate($otherDocument, 'Reunión del Comité');

        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->searchTable('refineria, cupet')
            ->assertCanSeeTableRecords([$refinery, $cupet])
            ->assertCanNotSeeTableRecords([$other]);
    }

    /**
     * @param  list<string>  $extraPermissions
     */
    private function administrator(array $extraPermissions = []): User
    {
        $role = Role::query()->create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo([
            $this->permission('view_any_plan_trabajo'),
            $this->permission('update_plan_trabajo'),
            ...array_map(fn (string $name): Permission => $this->permission($name), $extraPermissions),
        ]);

        $administrator = User::factory()->create();
        $administrator->assignRole($role);

        return $administrator;
    }

    private function generalPlan(User $user): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'anio' => 2027,
            'usuario_id' => $user->id,
        ]);
    }

    private function document(User $user, string $name): DocumentoPlanificacion
    {
        return DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => $name,
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'estado' => DocumentoPlanificacion::ESTADO_REVISION,
        ]);
    }

    private function candidate(DocumentoPlanificacion $document, string $activity): ActividadCandidata
    {
        return ActividadCandidata::query()->create([
            'documento_planificacion_id' => $document->id,
            'objetivo' => '',
            'actividad' => $activity,
            'categoria' => 'activity',
            'seleccionada' => true,
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
            'contenido_hash' => hash('sha256', $activity.$document->id),
        ]);
    }

    private function permission(string $name): Permission
    {
        return Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }
}
