<?php

namespace Tests\Feature\Filament\Resources;

use App\Filament\Resources\PlanAnualesGenerales\Pages\ConsultaExcelPlan;
use App\Filament\Resources\PlanAnualesGenerales\Pages\EditPlanAnualGeneral;
use App\Filament\Resources\PlanAnualesGenerales\RelationManagers\ActividadesRelationManager;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ConsultaExcelPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_selected_rows_are_added_with_their_complete_source_row_and_hierarchy(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $this->actingAs($administrator);

        $component = Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()]);
        $component->call('importSelectedRows', $this->payload($subgroup))
            ->assertHasNoErrors()
            ->assertReturned(fn (mixed $result): bool => $result === [
                'copiadas' => 1,
                'revisadas' => 0,
                'omitidas' => 0,
                'filas_revision' => [],
                'filas_omitidas' => [],
            ]);

        $activity = $plan->actividades()
            ->where('descripcion', 'Revisar el programa completo')
            ->firstOrFail();

        $this->assertSame('I. TRABAJO POLÍTICO', $activity->capitulo);
        $this->assertSame('UJC', $activity->grupo);
        $this->assertSame('Comité de base', $activity->subgrupo);
        $this->assertSame($subgroup->id, $activity->parent->estructura_nodo_id);
        $this->assertSame([
            'sheet' => 'Actividades',
            'row_number' => 12,
            'headers' => [
                'No',
                'Actividades',
                'Hora',
                'Lugar',
                'Dirige',
                'Participantes',
                'Observaciones',
            ],
            'cells' => [
                '7',
                'Revisar el programa completo',
                '09:00',
                'Sala de reuniones',
                'Ana Pérez',
                'Equipo de trabajo',
                'Conservar el detalle de la fila',
            ],
            'selected' => true,
            'target_node_id' => $subgroup->id,
            'chapter' => 'I. TRABAJO POLÍTICO',
            'group' => 'UJC',
            'subgroup' => 'Comité de base',
        ], $activity->datos_fuente);

        $this->assertDatabaseCount('documentos_planificacion', 0);
    }

    public function test_selected_rows_keep_repeated_group_occurrences_as_distinct_destinations(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $chapter = EstructuraPlanAnualNodo::query()->create([
            'nivel' => EstructuraPlanAnualNodo::NIVEL_CAPITULO,
            'nombre' => 'I. TRABAJO POLÍTICO',
            'clave' => sha1('capitulo-i'),
            'orden' => 1,
            'ruta' => 'trabajo-politico',
            'activo' => true,
        ]);
        $firstGroup = EstructuraPlanAnualNodo::query()->create([
            'parent_id' => $chapter->id,
            'nivel' => EstructuraPlanAnualNodo::NIVEL_GRUPO,
            'nombre' => 'PCC',
            'clave' => sha1('pcc'),
            'ocurrencia' => 1,
            'orden' => 4,
            'ruta' => 'trabajo-politico/pcc',
            'activo' => true,
        ]);
        $secondGroup = EstructuraPlanAnualNodo::query()->create([
            'parent_id' => $chapter->id,
            'nivel' => EstructuraPlanAnualNodo::NIVEL_GRUPO,
            'nombre' => 'PCC',
            'clave' => sha1('pcc'),
            'ocurrencia' => 2,
            'orden' => 11,
            'ruta' => 'trabajo-politico/pcc-2',
            'activo' => true,
        ]);
        $this->actingAs($administrator);

        $payload = $this->payload($firstGroup);
        $firstRow = $payload['rows'][0];
        $firstRow['source_row'] = 5;
        $firstRow['cells'][0] = '1';
        $firstRow['cells'][1] = 'Pleno del Comité Central del Partido';

        $secondRow = $firstRow;
        $secondRow['source_row'] = 12;
        $secondRow['node_id'] = $secondGroup->id;
        $secondRow['cells'][1] = 'Reunión del Comité del PCC';
        $payload['rows'] = [$firstRow, $secondRow];

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $payload)
            ->assertHasNoErrors()
            ->assertReturned(fn (mixed $result): bool => $result['copiadas'] === 2
                && $result['revisadas'] === 0
                && $result['omitidas'] === 0);

        $firstActivity = $plan->actividades()
            ->where('descripcion', 'Pleno del Comité Central del Partido')
            ->firstOrFail();
        $secondActivity = $plan->actividades()
            ->where('descripcion', 'Reunión del Comité del PCC')
            ->firstOrFail();

        $this->assertSame($firstGroup->id, $firstActivity->parent->estructura_nodo_id);
        $this->assertSame($secondGroup->id, $secondActivity->parent->estructura_nodo_id);
    }

    public function test_consulta_excel_uses_plan_groups_and_displays_their_badges_without_leaking_them(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $otherPlan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $chapter = $subgroup->parent->parent;
        $group = EstructuraPlanAnualNodo::query()->create([
            'plan_trabajo_id' => $plan->id,
            'parent_id' => $chapter->id,
            'nivel' => EstructuraPlanAnualNodo::NIVEL_GRUPO,
            'nombre' => 'Grupo exclusivo',
            'clave' => sha1('grupo-exclusivo'),
            'ocurrencia' => 1,
            'orden' => 3,
            'ruta' => 'trabajo-politico/grupo-exclusivo',
            'activo' => true,
        ]);
        $this->actingAs($administrator);

        $planPage = Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()]);
        $planGroup = collect($planPage->instance()->getStructureForBrowser())
            ->firstWhere('id', $group->id);

        $this->assertSame('Grupo exclusivo', $planGroup['name']);
        $this->assertNull($planGroup['badge']);

        $groupActivity = $plan->actividades()
            ->where('estructura_nodo_id', $group->id)
            ->firstOrFail();
        $groupActivity->update(['distintivo' => 'Prioritario']);

        $planGroup = collect(Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->instance()
            ->getStructureForBrowser())
            ->firstWhere('id', $group->id);
        $otherPlanStructure = collect(Livewire::test(ConsultaExcelPlan::class, ['record' => $otherPlan->getKey()])
            ->instance()
            ->getStructureForBrowser());

        $this->assertSame('Prioritario', $planGroup['badge']);
        $this->assertNull($otherPlanStructure->firstWhere('id', $group->id));

        $payload = $this->payload($subgroup);
        $payload['rows'][0]['node_id'] = $group->id;

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $payload)
            ->assertHasNoErrors()
            ->assertReturned(fn (mixed $result): bool => $result['copiadas'] === 1
                && $result['revisadas'] === 0);

        $importedActivity = $plan->actividades()
            ->where('descripcion', 'Revisar el programa completo')
            ->firstOrFail();
        $this->assertSame($group->id, $importedActivity->parent->estructura_nodo_id);
        $this->assertSame('Grupo exclusivo', $importedActivity->grupo);
    }

    public function test_numbered_selected_rows_keep_their_parent_activity_relationship(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $this->actingAs($administrator);

        $headers = [
            'ID', 'No', 'Actividades', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio',
            'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre', 'Hora', 'Lugar', 'Dirige',
            'Participantes', 'Observaciones',
        ];
        $parentCells = array_fill(0, count($headers), '');
        $parentCells[0] = '15';
        $parentCells[1] = '1';
        $parentCells[2] = 'Celebrar reunión de trabajo';
        $parentCells[3] = '12';
        $parentCells[15] = '09:00';
        $parentCells[16] = 'Sala de reuniones';
        $parentCells[17] = 'Ana Pérez';
        $parentCells[18] = 'Equipo técnico';
        $parentCells[19] = 'Fila original completa';

        $childCells = array_fill(0, count($headers), '');
        $childCells[0] = '16';
        $childCells[1] = '1.1';
        $childCells[2] = 'Preparar la presentación';
        $childCells[19] = 'Detalle de la subactividad';

        $payload = [
            'sheet' => 'Actividades',
            'headers' => $headers,
            'has_header' => true,
            'activity_column' => 2,
            'number_column' => 1,
            'rows' => [
                [
                    'source_row' => 4,
                    'node_id' => $subgroup->id,
                    'cells' => $parentCells,
                    'selected' => false,
                ],
                [
                    'source_row' => 5,
                    'node_id' => $subgroup->id,
                    'cells' => $childCells,
                    'selected' => true,
                ],
            ],
        ];

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $payload)
            ->assertHasNoErrors()
            ->assertReturned(fn (mixed $result): bool => $result === [
                'copiadas' => 2,
                'revisadas' => 0,
                'omitidas' => 0,
                'filas_revision' => [],
                'filas_omitidas' => [],
            ]);

        $parent = $plan->actividades()
            ->where('descripcion', 'Celebrar reunión de trabajo')
            ->firstOrFail();
        $child = $plan->actividades()
            ->where('descripcion', 'Preparar la presentación')
            ->firstOrFail();

        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame('1.1', $child->numero_fuente);
        $this->assertSame($childCells, $child->datos_fuente['cells']);
        $this->assertDatabaseCount('documentos_planificacion', 0);
    }

    public function test_parent_activity_is_reused_when_selected_children_are_imported_in_separate_batches(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $this->actingAs($administrator);

        $headers = ['No', 'Actividades', 'Enero', 'Hora', 'Lugar', 'Dirige', 'Participantes'];
        $parentCells = ['1', 'Celebrar reunión de trabajo', '12', '09:00', 'Sala', 'Ana', 'Equipo'];
        $firstChildCells = ['1.1', 'Preparar la presentación', '', '', '', '', ''];
        $secondChildCells = ['1.2', 'Revisar los acuerdos', '', '', '', '', ''];
        $basePayload = [
            'sheet' => 'Actividades',
            'headers' => $headers,
            'has_header' => true,
            'activity_column' => 1,
            'number_column' => 0,
            'rows' => [],
        ];
        $firstPayload = [
            ...$basePayload,
            'rows' => [
                ['source_row' => 4, 'node_id' => $subgroup->id, 'cells' => $parentCells, 'selected' => false],
                ['source_row' => 5, 'node_id' => $subgroup->id, 'cells' => $firstChildCells, 'selected' => true],
            ],
        ];
        $secondPayload = [
            ...$basePayload,
            'rows' => [
                ['source_row' => 4, 'node_id' => $subgroup->id, 'cells' => $parentCells, 'selected' => false],
                ['source_row' => 6, 'node_id' => $subgroup->id, 'cells' => $secondChildCells, 'selected' => true],
            ],
        ];

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $firstPayload)
            ->assertHasNoErrors();
        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $secondPayload)
            ->assertHasNoErrors();

        $parent = $plan->actividades()
            ->where('descripcion', 'Celebrar reunión de trabajo')
            ->firstOrFail();
        $firstChild = $plan->actividades()
            ->where('descripcion', 'Preparar la presentación')
            ->firstOrFail();
        $secondChild = $plan->actividades()
            ->where('descripcion', 'Revisar los acuerdos')
            ->firstOrFail();

        $this->assertSame(1, $plan->actividades()
            ->where('descripcion', 'Celebrar reunión de trabajo')
            ->count());
        $this->assertSame($parent->id, $firstChild->parent_id);
        $this->assertSame($parent->id, $secondChild->parent_id);
    }

    public function test_duplicate_selected_rows_are_left_for_review_without_duplicating_the_activity(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $this->actingAs($administrator);

        $component = Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()]);
        $component->call('importSelectedRows', $this->payload($subgroup));
        $component->call('importSelectedRows', $this->payload($subgroup))
            ->assertHasNoErrors()
            ->assertReturned(fn (mixed $result): bool => $result === [
                'copiadas' => 0,
                'revisadas' => 1,
                'omitidas' => 0,
                'filas_revision' => [[
                    'hoja' => 'Actividades',
                    'fila' => 12,
                    'capitulo' => 'I. TRABAJO POLÍTICO',
                    'grupo' => 'UJC',
                    'actividad' => 'Revisar el programa completo',
                    'motivo' => 'Actividad repetida en el plan destino (grupo «Comité de base»). Ya existe «Revisar el programa completo». Revísala antes de volver a incorporarla.',
                ]],
                'filas_omitidas' => [],
            ]);

        $this->assertSame(
            1,
            $plan->actividades()->where('descripcion', 'Revisar el programa completo')->count(),
        );
        $this->assertDatabaseCount('documentos_planificacion', 0);
    }

    public function test_rows_cannot_be_imported_into_a_chapter_instead_of_a_group_or_subgroup(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $chapter = $subgroup->parent->parent;
        $this->actingAs($administrator);

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $this->payload($chapter))
            ->assertReturned(fn (mixed $result): bool => ($result['error'] ?? null)
                === 'No se pudo asociar una de las filas a un grupo o subgrupo del plan.');

        $this->assertDatabaseMissing('actividades', [
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Revisar el programa completo',
        ]);
        $this->assertDatabaseCount('documentos_planificacion', 0);
    }

    public function test_context_rows_cannot_be_imported_without_a_selected_activity(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $this->actingAs($administrator);
        $payload = $this->payload($subgroup);
        $payload['rows'][0]['selected'] = false;

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $payload)
            ->assertReturned(fn (mixed $result): bool => ($result['error'] ?? null)
                === 'Selecciona al menos una actividad para añadir al plan.');

        $this->assertDatabaseMissing('actividades', [
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Revisar el programa completo',
        ]);
        $this->assertDatabaseCount('documentos_planificacion', 0);
    }

    public function test_unmapped_selected_activities_matching_the_search_are_added_before_the_first_chapter(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $this->actingAs($administrator);

        $component = Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()]);
        $component->call('importSelectedRows', $this->unmappedPayload([
            ['source_row' => 4, 'number' => '1', 'activity' => 'Organizar reunión en Habana'],
            ['source_row' => 5, 'number' => '2', 'activity' => 'Revisar reunión de Habana'],
        ]))
            ->assertHasNoErrors()
            ->assertReturned(fn (mixed $result): bool => $result === [
                'copiadas' => 2,
                'revisadas' => 0,
                'omitidas' => 0,
                'filas_revision' => [],
                'filas_omitidas' => [],
            ]);

        $firstUnmapped = $plan->actividades()
            ->where('descripcion', 'Organizar reunión en Habana')
            ->firstOrFail();
        $secondUnmapped = $plan->actividades()
            ->where('descripcion', 'Revisar reunión de Habana')
            ->firstOrFail();
        $chapterActivity = $plan->actividades()
            ->where('estructura_nodo_id', $subgroup->parent->parent->id)
            ->firstOrFail();

        $this->assertNull($firstUnmapped->parent_id);
        $this->assertNull($firstUnmapped->estructura_nodo_id);
        $this->assertNull($firstUnmapped->capitulo);
        $this->assertNull($firstUnmapped->grupo);
        $this->assertSame($firstUnmapped->id, $plan->actividades()->orderBy('orden')->orderBy('id')->value('id'));
        $this->assertSame($secondUnmapped->id, $plan->actividades()->orderBy('orden')->orderBy('id')->offset(1)->value('id'));
        $this->assertSame([
            'sheet' => 'Actividades',
            'row_number' => 4,
            'headers' => ['No', 'Actividades', 'Enero'],
            'cells' => ['1', 'Organizar reunión en Habana', 'X'],
            'selected' => true,
            'target_node_id' => null,
            'chapter' => null,
            'group' => null,
            'subgroup' => null,
        ], $firstUnmapped->datos_fuente);
        $this->assertTrue($firstUnmapped->orden < $chapterActivity->orden);
    }

    public function test_unmapped_selected_activities_must_match_the_search_term(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $this->seedStructure();
        $this->actingAs($administrator);

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $this->unmappedPayload([
                ['source_row' => 4, 'number' => '1', 'activity' => 'Preparar el acuerdo mensual'],
            ]))
            ->assertReturned(fn (mixed $result): bool => ($result['error'] ?? null)
                === 'Las actividades sin capítulo o grupo solo se pueden añadir si coinciden con la búsqueda o los filtros activos.');

        $this->assertDatabaseMissing('actividades', [
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Preparar el acuerdo mensual',
        ]);
        $this->assertDatabaseCount('documentos_planificacion', 0);
    }

    public function test_unmapped_activities_that_fail_a_column_filter_are_not_added(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $this->actingAs($administrator);
        $payload = $this->unmappedPayload([
            ['source_row' => 4, 'number' => '1', 'activity' => 'Organizar reunión en Habana'],
        ]);
        $payload['search_text'] = '';
        $payload['filter_model'] = [
            '__activity' => [
                'filterType' => 'text',
                'type' => 'contains',
                'filter' => 'ACUERDO',
            ],
        ];
        $payload['filter_columns'] = ['__activity' => 1];

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $payload)
            ->assertReturned(fn (mixed $result): bool => ($result['error'] ?? null)
                === 'Las actividades sin capítulo o grupo solo se pueden añadir si coinciden con la búsqueda o los filtros activos.');

        $this->assertDatabaseMissing('actividades', [
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Organizar reunión en Habana',
        ]);
        $this->assertDatabaseCount('documentos_planificacion', 0);
    }

    public function test_unmapped_activities_can_later_be_placed_under_a_chapter_or_group(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $this->actingAs($administrator);

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $this->unmappedPayload([
                ['source_row' => 4, 'number' => '1', 'activity' => 'Preparar encuentro semanal', 'selected' => false],
                ['source_row' => 5, 'number' => '1.1', 'activity' => 'Planificar reunión en Habana'],
                ['source_row' => 6, 'number' => '2', 'activity' => 'Revisar reunión en Habana'],
            ]))
            ->assertHasNoErrors();

        $underGroup = $plan->actividades()
            ->where('descripcion', 'Preparar encuentro semanal')
            ->firstOrFail();
        $underGroupChild = $plan->actividades()
            ->where('descripcion', 'Planificar reunión en Habana')
            ->firstOrFail();
        $underChapter = $plan->actividades()
            ->where('descripcion', 'Revisar reunión en Habana')
            ->firstOrFail();
        $chapter = $subgroup->parent->parent;
        $group = $subgroup->parent;

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->assertTableActionVisible('ubicarEnCapituloGrupo', $underGroup)
            ->callTableAction('ubicarEnCapituloGrupo', $underGroup, data: [
                'capitulo_id' => $chapter->id,
                'grupo_id' => $group->id,
            ])
            ->callTableAction('ubicarEnCapituloGrupo', $underChapter, data: [
                'capitulo_id' => $chapter->id,
                'grupo_id' => null,
            ]);

        $groupContainer = $plan->actividades()
            ->where('estructura_nodo_id', $group->id)
            ->firstOrFail();
        $chapterContainer = $plan->actividades()
            ->where('estructura_nodo_id', $chapter->id)
            ->firstOrFail();
        $underGroup->refresh();
        $underGroupChild->refresh();
        $underChapter->refresh();

        $this->assertSame($groupContainer->id, $underGroup->parent_id);
        $this->assertSame($group->id, $underGroup->estructura_nodo_id);
        $this->assertSame($chapter->nombre, $underGroup->capitulo);
        $this->assertSame($group->nombre, $underGroup->grupo);
        $this->assertStringStartsWith($groupContainer->ruta.'/', $underGroup->ruta);
        $this->assertSame($underGroup->id, $underGroupChild->parent_id);
        $this->assertSame($group->nombre, $underGroupChild->grupo);
        $this->assertStringStartsWith($underGroup->ruta.'/', $underGroupChild->ruta);
        $this->assertSame($chapterContainer->id, $underChapter->parent_id);
        $this->assertSame($chapter->id, $underChapter->estructura_nodo_id);
        $this->assertSame($chapter->nombre, $underChapter->capitulo);
        $this->assertNull($underChapter->grupo);

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $this->payload($group))
            ->assertHasNoErrors();

        $mappedActivity = $plan->actividades()
            ->where('descripcion', 'Revisar el programa completo')
            ->firstOrFail();

        $this->assertSame($groupContainer->id, $mappedActivity->parent_id);
    }

    public function test_unmapped_activities_matching_a_column_filter_are_added_to_the_plan(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $this->actingAs($administrator);
        $payload = $this->unmappedPayload([
            ['source_row' => 4, 'number' => '1', 'activity' => 'Organizar reunión en Habana'],
        ]);
        $payload['search_text'] = '';
        $payload['filter_model'] = [
            '__activity' => [
                'filterType' => 'text',
                'operator' => 'OR',
                'conditions' => [
                    ['filterType' => 'text', 'type' => 'contains', 'filter' => 'REUNIÓN'],
                    ['filterType' => 'text', 'type' => 'startsWith', 'filter' => 'Organizar'],
                ],
            ],
        ];
        $payload['filter_columns'] = ['__activity' => 1];

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $payload)
            ->assertHasNoErrors()
            ->assertReturned(function (mixed $result): bool {
                $this->assertSame(1, $result['copiadas']);
                $this->assertSame(0, $result['revisadas']);
                $this->assertSame(0, $result['omitidas']);
                $this->assertSame([], $result['filas_revision']);
                $this->assertSame([], $result['filas_omitidas']);

                return true;
            });

        $this->assertDatabaseHas('actividades', [
            'plan_trabajo_id' => $plan->id,
            'descripcion' => 'Organizar reunión en Habana',
        ]);
    }

    public function test_uninterpretable_selected_rows_are_reported_as_omitted(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $this->actingAs($administrator);
        $payload = $this->payload($subgroup);
        $payload['rows'][] = [
            'source_row' => 13,
            'node_id' => $subgroup->id,
            'cells' => ['8', '', '', '', '', '', ''],
            'selected' => true,
        ];

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $payload)
            ->assertHasNoErrors()
            ->assertReturned(function (mixed $result): bool {
                $this->assertSame(1, $result['copiadas']);
                $this->assertSame(0, $result['revisadas']);
                $this->assertSame(1, $result['omitidas']);
                $this->assertSame([], $result['filas_revision']);
                $this->assertSame([[
                    'hoja' => 'Actividades',
                    'fila' => 13,
                    'capitulo' => 'I. TRABAJO POLÍTICO',
                    'grupo' => 'UJC',
                    'actividad' => '',
                    'motivo' => 'No se pudo interpretar la fila como una actividad válida.',
                ]], $result['filas_omitidas']);

                return true;
            });

        $this->assertDatabaseCount('documentos_planificacion', 0);
    }

    public function test_all_uninterpretable_selected_rows_return_their_report_without_creating_a_temporary_document(): void
    {
        $administrator = $this->administrator();
        $plan = $this->plan($administrator);
        $subgroup = $this->seedStructure();
        $this->actingAs($administrator);
        $payload = $this->payload($subgroup);
        $payload['rows'][0]['cells'][1] = '';

        Livewire::test(ConsultaExcelPlan::class, ['record' => $plan->getKey()])
            ->call('importSelectedRows', $payload)
            ->assertHasNoErrors()
            ->assertReturned(function (mixed $result): bool {
                $this->assertSame(0, $result['copiadas']);
                $this->assertSame(0, $result['revisadas']);
                $this->assertSame(1, $result['omitidas']);
                $this->assertSame([], $result['filas_revision']);
                $this->assertSame('I. TRABAJO POLÍTICO', $result['filas_omitidas'][0]['capitulo']);
                $this->assertSame('UJC', $result['filas_omitidas'][0]['grupo']);

                return true;
            });

        $this->assertDatabaseCount('documentos_planificacion', 0);
    }

    private function administrator(): User
    {
        $role = Role::query()->create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);

        foreach (['view_any_plan_trabajo', 'update_plan_trabajo'] as $permissionName) {
            $permission = Permission::query()->create([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permission);
        }

        $administrator = User::factory()->create();
        $administrator->assignRole($role);

        return $administrator;
    }

    private function plan(User $owner): PlanTrabajo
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

    private function seedStructure(): EstructuraPlanAnualNodo
    {
        $chapter = EstructuraPlanAnualNodo::query()->create([
            'nivel' => EstructuraPlanAnualNodo::NIVEL_CAPITULO,
            'nombre' => 'I. TRABAJO POLÍTICO',
            'clave' => sha1('capitulo'),
            'orden' => 1,
            'ruta' => 'trabajo-politico',
            'activo' => true,
        ]);
        $group = EstructuraPlanAnualNodo::query()->create([
            'parent_id' => $chapter->id,
            'nivel' => EstructuraPlanAnualNodo::NIVEL_GRUPO,
            'nombre' => 'UJC',
            'clave' => sha1('grupo-ujc'),
            'orden' => 1,
            'ruta' => 'trabajo-politico/ujc',
            'activo' => true,
        ]);

        return EstructuraPlanAnualNodo::query()->create([
            'parent_id' => $group->id,
            'nivel' => EstructuraPlanAnualNodo::NIVEL_SUBGRUPO,
            'nombre' => 'Comité de base',
            'clave' => sha1('subgrupo-comite'),
            'orden' => 1,
            'ruta' => 'trabajo-politico/ujc/comite-de-base',
            'activo' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(EstructuraPlanAnualNodo $destination): array
    {
        return [
            'sheet' => 'Actividades',
            'headers' => [
                'No',
                'Actividades',
                'Hora',
                'Lugar',
                'Dirige',
                'Participantes',
                'Observaciones',
            ],
            'has_header' => true,
            'activity_column' => 1,
            'number_column' => 0,
            'search_text' => '',
            'rows' => [[
                'source_row' => 12,
                'node_id' => $destination->id,
                'cells' => [
                    '7',
                    'Revisar el programa completo',
                    '09:00',
                    'Sala de reuniones',
                    'Ana Pérez',
                    'Equipo de trabajo',
                    'Conservar el detalle de la fila',
                ],
            ]],
        ];
    }

    /**
     * @param  list<array{source_row: int, number: string, activity: string, selected?: bool}>  $activities
     * @return array<string, mixed>
     */
    private function unmappedPayload(array $activities): array
    {
        return [
            'sheet' => 'Actividades',
            'headers' => ['No', 'Actividades', 'Enero'],
            'has_header' => true,
            'activity_column' => 1,
            'number_column' => 0,
            'search_text' => 'REUNIÓN',
            'rows' => array_map(
                static fn (array $activity): array => [
                    'source_row' => $activity['source_row'],
                    'node_id' => null,
                    'cells' => [$activity['number'], $activity['activity'], 'X'],
                    'selected' => $activity['selected'] ?? true,
                ],
                $activities,
            ),
        ];
    }
}
