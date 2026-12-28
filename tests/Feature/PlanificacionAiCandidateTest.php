<?php

namespace Tests\Feature;

use App\Models\Actividad;
use App\Models\ActividadCandidata;
use App\Models\Chumano\Area;
use App\Models\DocumentoPlanificacion;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\GenerateAnnualGeneralPlan;
use App\Services\StoreActivityCandidates;
use App\Services\StructuredActivityParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PlanificacionAiCandidateTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_rules_exclude_notes_non_strategic_wrong_area_and_out_of_year_items(): void
    {
        $parentArea = Area::query()->create(['name' => 'Tecnología']);
        $area = Area::query()->create([
            'name' => 'Informática',
            'parent_id' => $parentArea->id,
        ]);
        $user = User::factory()->create();
        $document = $this->createDocument($user, [
            'anio' => 2027,
            'area_filter_ids' => [$parentArea->id],
            'solo_estrategicas' => true,
        ]);

        $stored = app(StoreActivityCandidates::class)->store($document, [
            $this->activityData(),
            $this->activityData([
                'category' => 'note',
                'activity' => 'La reunión informativa será el próximo viernes.',
                'source_excerpt' => 'Se informa la fecha de la reunión.',
            ]),
            $this->activityData([
                'objective' => 'Objetivo no estratégico',
                'activity' => 'Actualizar un inventario rutinario.',
                'is_strategic' => false,
            ]),
            $this->activityData([
                'objective' => 'Objetivo de otra área',
                'activity' => 'Actualizar el registro de contratos.',
                'department' => 'Contratación',
            ]),
            $this->activityData([
                'objective' => 'Objetivo futuro',
                'activity' => 'Renovar licencias de software.',
                'period' => '2028-03',
            ]),
        ]);

        $this->assertSame(5, $stored);
        $this->assertSame(1, ActividadCandidata::query()->where('estado', ActividadCandidata::ESTADO_PENDIENTE)->count());
        $this->assertSame(4, ActividadCandidata::query()->where('estado', ActividadCandidata::ESTADO_EXCLUIDA)->count());
        $this->assertDatabaseHas('actividades_candidatas', [
            'actividad' => 'Realizar mantenimiento preventivo a los servidores.',
            'area_id' => $area->id,
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
        ]);
        $this->assertDatabaseHas('actividades_candidatas', [
            'periodo' => '2028-03',
            'motivo_exclusion' => 'El período detectado no corresponde al año seleccionado.',
        ]);
    }

    public function test_duplicate_candidates_from_another_document_are_excluded(): void
    {
        $user = User::factory()->create();
        $firstDocument = $this->createDocument($user, ['anio' => 2027]);
        $secondDocument = $this->createDocument($user, ['anio' => 2027]);
        $store = app(StoreActivityCandidates::class);
        $activity = $this->activityData();

        $store->store($firstDocument, [$activity]);
        $store->store($secondDocument, [$activity]);

        $duplicate = ActividadCandidata::query()
            ->where('documento_planificacion_id', $secondDocument->id)
            ->firstOrFail();

        $this->assertSame(ActividadCandidata::ESTADO_EXCLUIDA, $duplicate->estado);
        $this->assertSame('Actividad repetida detectada en otro documento.', $duplicate->motivo_exclusion);
    }

    public function test_missing_selected_area_does_not_disable_area_filter(): void
    {
        $user = User::factory()->create();
        $document = $this->createDocument($user, ['area_filter_ids' => [999999]]);

        app(StoreActivityCandidates::class)->store($document, [$this->activityData()]);

        $this->assertDatabaseHas('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'estado' => ActividadCandidata::ESTADO_EXCLUIDA,
            'motivo_exclusion' => 'El departamento detectado no coincide con las áreas seleccionadas.',
        ]);
    }

    public function test_xlsx_hierarchy_and_selection_are_saved_for_candidate_review(): void
    {
        $user = User::factory()->create();
        $document = $this->createDocument($user, ['palabra_filtro' => 'ALAMO']);

        $activities = app(StructuredActivityParser::class)->parseSpreadsheet([
            $this->workbookRow(1, ['ID', 'No', 'ACTIVIDADES', '', '', '', '', '', '', '', '', '', '', '', '', 'HORA', 'LUGAR']),
            $this->workbookRow(2, ['1', 'I. TRABAJO POLÍTICO', '']),
            $this->workbookRow(3, ['2', 'UJC', '']),
            $this->workbookRow(7, ['3', '2', 'Reunión del Comité UJC', '', '', '', '', '', '', '', '', '', '', '', '', '09:00', 'Proyecto Álamos']),
            $this->workbookRow(8, ['', '2.1', 'Comprar café para la reunión']),
            $this->workbookRow(9, ['', '3', 'Revisar contratos', '', '', '', '', '', '', '', '', '', '', '', '', '11:00', 'MaryTierra']),
        ], 2027);

        app(StoreActivityCandidates::class)->store($document, $activities);

        $this->assertDatabaseHas('actividades_candidatas', [
            'actividad' => 'Reunión del Comité UJC',
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
            'numero_fuente' => '2',
            'lugar_fuente' => 'Proyecto Álamos',
            'entidad_detectada' => true,
            'seleccionada' => true,
        ]);
        $this->assertDatabaseHas('actividades_candidatas', [
            'actividad' => 'Comprar café para la reunión',
            'numero_fuente' => '2.1',
            'actividad_padre' => 'Reunión del Comité UJC',
            'lugar_fuente' => 'Proyecto Álamos',
            'entidad_detectada' => true,
            'seleccionada' => true,
        ]);
        $this->assertDatabaseHas('actividades_candidatas', [
            'actividad' => 'Revisar contratos',
            'entidad_detectada' => false,
            'seleccionada' => false,
            'estado' => ActividadCandidata::ESTADO_EXCLUIDA,
            'motivo_exclusion' => 'No se encontró la palabra clave «ALAMO» en el contenido.',
        ]);
    }

    public function test_approved_candidates_generate_one_general_plan_and_repeated_generation_is_idempotent(): void
    {
        $administrator = User::factory()->create();
        $role = Role::query()->firstOrCreate([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administrator->assignRole($role);
        $document = $this->createDocument($administrator, ['anio' => 2027]);
        $otherDocument = $this->createDocument($administrator, ['anio' => 2027]);

        $this->createApprovedCandidate($document, 'hash-one', 'Instalar respaldo automatizado.');
        $this->createApprovedCandidate($document, 'hash-two', 'Probar recuperación de respaldos.');
        $unselected = $this->createApprovedCandidate($document, 'hash-three', 'Revisar el inventario de equipos.');
        $unselected->update(['seleccionada' => false]);
        $otherDocumentCandidate = $this->createApprovedCandidate($otherDocument, 'hash-other-document', 'Actividad de otro documento.');

        $generator = app(GenerateAnnualGeneralPlan::class);
        $plan = $generator->generate($document, $administrator);

        $this->assertSame(PlanTrabajo::TIPO_GENERAL, $plan->tipo);
        $this->assertSame(PlanTrabajo::AMBITO_ENTIDAD, $plan->ambito);
        $this->assertSame(2027, $plan->anio);
        $this->assertNull($plan->area_id);
        $this->assertSame(0, $plan->objetivos()->count());
        $this->assertSame(2, $plan->actividades()->count());
        $this->assertDatabaseHas('actividades', [
            'descripcion' => 'Instalar respaldo automatizado.',
            'capitulo' => 'I. TRABAJO POLÍTICO',
            'grupo' => 'UJC',
            'numero_fuente' => '1.1',
            'lugar' => 'MaryTierra',
            'responsable_text' => 'Departamento de Informática',
            'responsable_id' => $administrator->id,
            'periodo' => '2027-03',
        ]);
        $this->assertSame(2, ActividadCandidata::query()->where('estado', ActividadCandidata::ESTADO_GENERADA)->count());
        $this->assertSame(ActividadCandidata::ESTADO_APROBADA, $otherDocumentCandidate->fresh()->estado);
        $this->assertNull($otherDocumentCandidate->fresh()->actividad_generada_id);
        $this->assertDatabaseHas('actividades_candidatas', [
            'id' => $unselected->id,
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'actividad_generada_id' => null,
        ]);

        $again = $generator->generate($document, $administrator);

        $this->assertSame($plan->id, $again->id);
        $this->assertSame(2, Actividad::query()->count());
        $this->assertSame(1, PlanTrabajo::query()->where('tipo', PlanTrabajo::TIPO_GENERAL)->where('anio', 2027)->count());
    }

    public function test_generation_copies_selected_nodes_with_their_ancestors_as_containers(): void
    {
        $administrator = User::factory()->create();
        $role = Role::query()->firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $administrator->assignRole($role);
        $document = $this->createDocument($administrator, ['anio' => 2027]);

        $chapter = $this->createApprovedCandidate($document, 'hash-chapter', 'I. TRABAJO POLÍTICO', [
            'categoria' => 'chapter',
            'nivel' => 'capitulo',
            'ruta' => 'capitulo-trabajo-politico',
            'orden' => 1,
            'seleccionada' => false,
        ]);
        $group = $this->createApprovedCandidate($document, 'hash-group', 'UJC', [
            'categoria' => 'group',
            'nivel' => 'grupo',
            'ruta' => 'capitulo-trabajo-politico/grupo-ujc',
            'orden' => 1,
            'seleccionada' => false,
        ]);
        $group->update(['parent_id' => $chapter->id]);
        $activity = $this->createApprovedCandidate($document, 'hash-leaf', 'Reunión del Comité UJC', [
            'nivel' => 'actividad',
            'ruta' => 'capitulo-trabajo-politico/grupo-ujc/actividad-reunion',
            'orden' => 1,
        ]);
        $activity->update(['parent_id' => $group->id]);

        $plan = app(GenerateAnnualGeneralPlan::class)->generate($document, $administrator);

        $this->assertSame(3, $plan->actividades()->count());

        $generatedChapter = Actividad::query()->where('descripcion', 'I. TRABAJO POLÍTICO')->first();
        $generatedGroup = Actividad::query()->where('descripcion', 'UJC')->first();
        $generatedActivity = Actividad::query()->where('descripcion', 'Reunión del Comité UJC')->first();

        $this->assertNull($generatedChapter->parent_id);
        $this->assertSame($generatedChapter->id, $generatedGroup->parent_id);
        $this->assertSame($generatedGroup->id, $generatedActivity->parent_id);
        $this->assertSame('capitulo', $generatedChapter->nivel);
        $this->assertSame('grupo', $generatedGroup->nivel);
        // La ruta se toma del nodo canónico de la estructura fija, no de la
        // ruta provisional que traía la candidata.
        $this->assertSame(
            EstructuraPlanAnualNodo::query()->where('nombre', 'I. TRABAJO POLÍTICO')->value('ruta'),
            $generatedChapter->ruta,
        );

        // Los ancestros entran como contenedores y quedan marcados como generados.
        $this->assertSame(ActividadCandidata::ESTADO_GENERADA, $chapter->fresh()->estado);
        $this->assertSame(ActividadCandidata::ESTADO_GENERADA, $group->fresh()->estado);
        $this->assertSame($generatedActivity->id, $activity->fresh()->actividad_generada_id);
    }

    public function test_generation_copies_candidate_occurrences_with_the_document_year(): void
    {
        $administrator = User::factory()->create();
        $role = Role::query()->firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $administrator->assignRole($role);
        $document = $this->createDocument($administrator, ['anio' => 2027]);

        $candidate = $this->createApprovedCandidate($document, 'hash-with-occurrences', 'Reunión del Comité UJC', [
            'hora_inicio' => '09:00',
            'hora_fin' => '11:00',
        ]);
        $candidate->ocurrencias()->createMany([
            ['mes' => 3, 'dia_inicio' => 10, 'dia_fin' => 11, 'texto_original' => '10-11', 'orden' => 1],
            ['mes' => 3, 'dia_inicio' => 15, 'dia_fin' => 15, 'texto_original' => '15', 'orden' => 2],
            ['mes' => 12, 'dia_inicio' => 31, 'dia_fin' => 31, 'texto_original' => '31', 'orden' => 3],
        ]);

        $plan = app(GenerateAnnualGeneralPlan::class)->generate($document, $administrator);

        $activity = $plan->actividades()->first();
        $occurrences = $activity->ocurrencias;

        $this->assertCount(3, $occurrences);
        $this->assertSame('2027-03-10', $occurrences[0]->fecha_inicio->toDateString());
        $this->assertSame('2027-03-11', $occurrences[0]->fecha_fin->toDateString());
        $this->assertSame('2027-03-15', $occurrences[1]->fecha_inicio->toDateString());
        $this->assertNull($occurrences[1]->fecha_fin);
        $this->assertSame('2027-12-31', $occurrences[2]->fecha_inicio->toDateString());
        $this->assertSame('09:00', $occurrences[0]->hora_inicio);
        $this->assertSame('11:00', $occurrences[0]->hora_fin);
        $this->assertSame('MaryTierra', $occurrences[0]->lugar);
        $this->assertSame('pendiente', $occurrences[0]->estado);

        // Repetir la generación no duplica las ocurrencias.
        app(GenerateAnnualGeneralPlan::class)->generate($document, $administrator);

        $this->assertCount(3, $activity->fresh()->ocurrencias);
    }

    public function test_generation_skips_dates_that_do_not_exist_in_the_plan_year(): void
    {
        $administrator = User::factory()->create();
        $role = Role::query()->firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $administrator->assignRole($role);
        $document = $this->createDocument($administrator, ['anio' => 2027]);

        $candidate = $this->createApprovedCandidate($document, 'hash-invalid-date', 'Reunión del Comité UJC');
        $candidate->ocurrencias()->createMany([
            ['mes' => 2, 'dia_inicio' => 30, 'dia_fin' => 30, 'texto_original' => '30', 'orden' => 1],
            ['mes' => 4, 'dia_inicio' => 10, 'dia_fin' => 10, 'texto_original' => '10', 'orden' => 2],
        ]);

        $plan = app(GenerateAnnualGeneralPlan::class)->generate($document, $administrator);

        $this->assertSame(
            ['2027-04-10'],
            $plan->actividades()->first()->ocurrencias()->pluck('fecha_inicio')->map(fn ($fecha) => $fecha->toDateString())->all(),
        );
    }

    public function test_generation_requires_an_administrator(): void
    {
        $user = User::factory()->create();
        $document = $this->createDocument($user);
        $this->createApprovedCandidate($document, 'hash-role', 'Instalar respaldo automatizado.');

        try {
            app(GenerateAnnualGeneralPlan::class)->generate($document, $user);

            $this->fail('Se esperaba una excepción de acceso denegado.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_approved_note_candidates_are_not_added_to_the_general_plan(): void
    {
        $administrator = User::factory()->create();
        $role = Role::query()->firstOrCreate([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administrator->assignRole($role);
        $document = $this->createDocument($administrator, ['anio' => 2027]);

        $this->createApprovedCandidate($document, 'hash-activity', 'Instalar respaldo automatizado.');
        $note = $this->createApprovedCandidate($document, 'hash-note', 'La reunión informativa será el próximo viernes.');
        $note->update(['categoria' => 'note']);

        $plan = app(GenerateAnnualGeneralPlan::class)->generate($document, $administrator);

        $this->assertSame(1, $plan->actividades()->count());
        $this->assertDatabaseHas('actividades_candidatas', [
            'id' => $note->id,
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'actividad_generada_id' => null,
        ]);
    }

    public function test_generation_appends_new_activities_without_erasing_existing_ones_or_objectives(): void
    {
        $administrator = User::factory()->create();
        $role = Role::query()->firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $administrator->assignRole($role);

        $firstDocument = $this->createDocument($administrator, ['anio' => 2027]);
        $this->createApprovedCandidate($firstDocument, 'hash-first', 'Actividad inicial');
        $plan = app(GenerateAnnualGeneralPlan::class)->generate($firstDocument, $administrator);
        $plan->objetivos()->create([
            'descripcion' => 'Objetivo vigente del plan',
            'orden' => 1,
        ]);

        $secondDocument = $this->createDocument($administrator, ['anio' => 2027]);
        $this->createApprovedCandidate($secondDocument, 'hash-second', 'Actividad nueva');
        $samePlan = app(GenerateAnnualGeneralPlan::class)->generate($secondDocument, $administrator);

        $this->assertSame($plan->id, $samePlan->id);
        $this->assertSame(2, $samePlan->actividades()->count());
        $this->assertSame(1, $samePlan->objetivos()->count());
        $this->assertDatabaseHas('actividades', [
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Actividad inicial',
        ]);
        $this->assertDatabaseHas('actividades', [
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Actividad nueva',
        ]);
    }

    private function createDocument(User $user, array $overrides = []): DocumentoPlanificacion
    {
        return DocumentoPlanificacion::query()->create(array_merge([
            'subido_por' => $user->id,
            'nombre' => 'Plan institucional',
            'archivo_path' => 'documentos-planificacion/fuente.pdf',
            'disco' => 'local',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'anio' => 2027,
            'solo_estrategicas' => false,
            'excluir_duplicadas' => true,
            'estado' => DocumentoPlanificacion::ESTADO_REVISION,
        ], $overrides));
    }

    /**
     * @return array{sheet: string, row_number: int, cells: list<string>}
     */
    private function workbookRow(int $rowNumber, array $cells): array
    {
        return [
            'sheet' => 'xl/worksheets/sheet1.xml',
            'row_number' => $rowNumber,
            'cells' => $cells,
        ];
    }

    private function createApprovedCandidate(DocumentoPlanificacion $document, string $hash, string $activity, array $overrides = []): ActividadCandidata
    {
        return ActividadCandidata::query()->create(array_merge([
            'documento_planificacion_id' => $document->id,
            'objetivo' => 'Garantizar la estabilidad tecnológica',
            'actividad' => $activity,
            'responsable' => 'Departamento de Informática',
            'responsable_id' => $document->subido_por,
            'departamento' => 'Informática',
            'categoria' => 'activity',
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
            'numero_fuente' => '1.1',
            'actividad_padre' => 'Reunión del Comité UJC',
            'lugar_fuente' => 'MaryTierra',
            'es_estrategica' => true,
            'periodo' => '2027-03',
            'indicador' => 'Porcentaje de servicios disponibles',
            'recursos' => 'Herramientas de respaldo',
            'observaciones' => 'Coordinar con el equipo técnico.',
            'texto_fuente' => $activity,
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'contenido_hash' => hash('sha256', $hash),
        ], $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private function activityData(array $overrides = []): array
    {
        return array_merge([
            'category' => 'activity',
            'objective' => 'Garantizar la estabilidad tecnológica',
            'activity' => 'Realizar mantenimiento preventivo a los servidores.',
            'responsible' => 'Departamento de Informática',
            'department' => 'Dirección de Informática',
            'period' => '2027-03',
            'start_date' => '',
            'end_date' => '',
            'indicator' => 'Porcentaje de servidores mantenidos',
            'resources' => 'Herramientas de monitoreo',
            'observations' => '',
            'is_strategic' => true,
            'source_excerpt' => 'Actividad: Realizar mantenimiento preventivo a los servidores.',
        ], $overrides);
    }
}
