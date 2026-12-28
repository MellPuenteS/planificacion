<?php

namespace Tests\Feature\Filament\Resources;

use App\Filament\Resources\ActividadCandidatas\Pages\ListActividadCandidatas;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ActividadCandidatasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_candidate_preview_can_be_filtered_to_a_single_uploaded_document(): void
    {
        $administrator = $this->createAdministrator();
        $selectedDocument = $this->createDocument($administrator, 'Documento seleccionado');
        $otherDocument = $this->createDocument($administrator, 'Otro documento');
        $selectedCandidate = $this->createCandidate($selectedDocument, 'Candidata seleccionada');
        $otherCandidate = $this->createCandidate($otherDocument, 'Candidata de otro documento');
        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->filterTable('documento_planificacion_id', $selectedDocument)
            ->assertCanSeeTableRecords([$selectedCandidate])
            ->assertCanNotSeeTableRecords([$otherCandidate]);
    }

    public function test_approving_a_selected_candidate_persists_its_review_state(): void
    {
        $administrator = $this->createAdministrator();
        $document = $this->createDocument($administrator, 'Documento a revisar');
        $candidate = $this->createCandidate($document, 'Actividad seleccionada');
        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->callTableAction('aprobar', $candidate);

        $this->assertSame(ActividadCandidata::ESTADO_APROBADA, $candidate->fresh()->estado);
        $this->assertSame($administrator->id, $candidate->fresh()->revisado_por);
    }

    public function test_bulk_approval_approves_only_included_candidates(): void
    {
        $administrator = $this->createAdministrator();
        $document = $this->createDocument($administrator, 'Documento de aprobación');
        $includedCandidate = $this->createCandidate($document, 'Actividad incluida');
        $excludedCandidate = $this->createCandidate($document, 'Actividad desmarcada', selected: false);
        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->filterTable('documento_planificacion_id', $document)
            ->callTableAction('aprobarIncluidas');

        $this->assertSame(ActividadCandidata::ESTADO_APROBADA, $includedCandidate->fresh()->estado);
        $this->assertSame(ActividadCandidata::ESTADO_PENDIENTE, $excludedCandidate->fresh()->estado);
    }

    public function test_marking_matches_selects_all_filtered_results_regardless_of_pagination(): void
    {
        $administrator = $this->createAdministrator();
        $document = $this->createDocument($administrator, 'Documento con coincidencias');

        $matches = collect(range(1, 30))->map(fn (int $index): ActividadCandidata => $this->createCandidate(
            $document,
            "Actividad detectada {$index}",
            selected: false,
            overrides: ['entidad_detectada' => true],
        ));
        $notDetected = $this->createCandidate($document, 'Actividad no detectada', selected: false, overrides: [
            'entidad_detectada' => false,
        ]);
        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->filterTable('documento_planificacion_id', $document)
            ->filterTable('entidad_detectada', '1')
            ->callTableAction('marcarCoincidencias');

        $this->assertTrue($matches->every(fn (ActividadCandidata $candidate): bool => $candidate->fresh()->seleccionada));
        $this->assertFalse($notDetected->fresh()->seleccionada);
    }

    public function test_approving_included_candidates_does_not_touch_other_documents(): void
    {
        $administrator = $this->createAdministrator();
        $document = $this->createDocument($administrator, 'Documento a aprobar');
        $otherDocument = $this->createDocument($administrator, 'Otro documento');

        $included = $this->createCandidate($document, 'Actividad incluida');
        $otherIncluded = $this->createCandidate($otherDocument, 'Actividad de otro documento');
        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->filterTable('documento_planificacion_id', $document)
            ->callTableAction('aprobarIncluidas');

        $this->assertSame(ActividadCandidata::ESTADO_APROBADA, $included->fresh()->estado);
        $this->assertSame(ActividadCandidata::ESTADO_PENDIENTE, $otherIncluded->fresh()->estado);
    }

    public function test_toggling_a_mother_node_selects_its_whole_branch(): void
    {
        $administrator = $this->createAdministrator();
        $document = $this->createDocument($administrator, 'Documento con árbol');
        $chapter = $this->createCandidate($document, 'I. TRABAJO POLÍTICO', selected: false, overrides: [
            'categoria' => 'chapter',
            'nivel' => 'capitulo',
            'ruta' => 'capitulo-trabajo-politico',
        ]);
        $group = $this->createCandidate($document, 'UJC', selected: false, overrides: [
            'categoria' => 'group',
            'nivel' => 'grupo',
            'ruta' => 'capitulo-trabajo-politico/grupo-ujc',
            'parent_id' => $chapter->id,
        ]);
        $activity = $this->createCandidate($document, 'Reunión del Comité UJC', selected: false, overrides: [
            'ruta' => 'capitulo-trabajo-politico/grupo-ujc/actividad-reunion',
            'parent_id' => $group->id,
        ]);
        $otherBranch = $this->createCandidate($document, 'Otra rama', selected: false, overrides: [
            'ruta' => 'capitulo-otro/grupo-otro/actividad-otra',
        ]);
        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->call('toggleSeleccion', $group->getKey(), true);

        $this->assertTrue($group->fresh()->seleccionada);
        $this->assertSame('manual', $group->fresh()->seleccion);
        $this->assertTrue($activity->fresh()->seleccionada);
        $this->assertSame('por_padre', $activity->fresh()->seleccion);
        // La cascada baja, no sube: el capítulo y las otras ramas no cambian.
        $this->assertFalse($chapter->fresh()->seleccionada);
        $this->assertFalse($otherBranch->fresh()->seleccionada);
    }

    public function test_toggling_a_mother_node_off_clears_its_whole_branch(): void
    {
        $administrator = $this->createAdministrator();
        $document = $this->createDocument($administrator, 'Documento con árbol');
        $group = $this->createCandidate($document, 'UJC', overrides: [
            'categoria' => 'group',
            'nivel' => 'grupo',
            'ruta' => 'capitulo-trabajo-politico/grupo-ujc',
        ]);
        $activity = $this->createCandidate($document, 'Reunión del Comité UJC', overrides: [
            'ruta' => 'capitulo-trabajo-politico/grupo-ujc/actividad-reunion',
            'parent_id' => $group->id,
            'seleccion' => 'por_padre',
        ]);
        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->call('toggleSeleccion', $group->getKey(), false);

        $this->assertFalse($group->fresh()->seleccionada);
        $this->assertSame('no', $group->fresh()->seleccion);
        $this->assertFalse($activity->fresh()->seleccionada);
        $this->assertSame('no', $activity->fresh()->seleccion);
    }

    public function test_branch_cascade_does_not_touch_candidates_already_generated(): void
    {
        $administrator = $this->createAdministrator();
        $document = $this->createDocument($administrator, 'Documento con árbol');
        $group = $this->createCandidate($document, 'UJC', selected: false, overrides: [
            'categoria' => 'group',
            'nivel' => 'grupo',
            'ruta' => 'capitulo-trabajo-politico/grupo-ujc',
        ]);
        $generated = $this->createCandidate($document, 'Reunión ya guardada', selected: false, overrides: [
            'ruta' => 'capitulo-trabajo-politico/grupo-ujc/actividad-generada',
            'parent_id' => $group->id,
            'estado' => ActividadCandidata::ESTADO_GENERADA,
        ]);
        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->call('toggleSeleccion', $group->getKey(), true);

        $this->assertTrue($group->fresh()->seleccionada);
        $this->assertFalse($generated->fresh()->seleccionada);
        $this->assertSame(ActividadCandidata::ESTADO_GENERADA, $generated->fresh()->estado);
    }

    public function test_guardar_plan_general_action_from_review_creates_the_plan_with_selected_approved_activities(): void
    {
        $administrator = $this->createAdministrator();
        $document = $this->createDocument($administrator, 'Plan anual del grupo');
        $activity = $this->createCandidate($document, 'Reunión del Comité UJC', overrides: [
            'estado' => ActividadCandidata::ESTADO_APROBADA,
        ]);
        // Aprobada pero desmarcada: no entra al plan.
        $this->createCandidate($document, 'Actividad desmarcada', overrides: [
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'seleccionada' => false,
        ]);
        // Pendiente: aún no fue revisada.
        $this->createCandidate($document, 'Actividad pendiente');
        $this->actingAs($administrator);

        Livewire::test(ListActividadCandidatas::class)
            ->callTableAction('guardarPlanGeneral', null, ['documento_planificacion_id' => $document->id]);

        $plan = PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->where('anio', $document->anio)
            ->firstOrFail();
        $this->assertSame($plan->id, $activity->fresh()->actividad_generada_id);
        $this->assertSame(ActividadCandidata::ESTADO_GENERADA, $activity->fresh()->estado);
        $this->assertSame(1, $plan->actividades()->count());
    }

    private function createAdministrator(): User
    {
        $role = Role::query()->create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo([
            $this->permission('view_any_actividad_candidata'),
            $this->permission('update_actividad_candidata'),
        ]);

        $administrator = User::factory()->create();
        $administrator->assignRole($role);

        return $administrator;
    }

    private function permission(string $name): Permission
    {
        return Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    private function createDocument(User $user, string $name): DocumentoPlanificacion
    {
        return DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => $name,
            'archivo_path' => "documentos-planificacion/{$name}.xlsx",
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'actividad',
            'estado' => DocumentoPlanificacion::ESTADO_REVISION,
        ]);
    }

    private function createCandidate(DocumentoPlanificacion $document, string $activity, bool $selected = true, array $overrides = []): ActividadCandidata
    {
        return ActividadCandidata::query()->create(array_merge([
            'documento_planificacion_id' => $document->id,
            'objetivo' => '',
            'actividad' => $activity,
            'categoria' => 'activity',
            'seleccionada' => $selected,
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
            'contenido_hash' => hash('sha256', $activity),
        ], $overrides));
    }
}
