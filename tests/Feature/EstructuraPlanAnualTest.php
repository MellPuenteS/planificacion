<?php

namespace Tests\Feature;

use App\Filament\Resources\DocumentoPlanificacions\Pages\ViewDocumentoPlanificacion;
use App\Filament\Resources\PlanAnualesGenerales\Pages\EditPlanAnualGeneral;
use App\Filament\Resources\PlanAnualesGenerales\RelationManagers\ActividadesRelationManager;
use App\Models\Actividad;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\BuildEstructuraPlanAnual;
use App\Services\DocumentPreviewText;
use App\Services\EnsurePlanEstructura;
use App\Services\GenerateAnnualGeneralPlan;
use App\Services\SearchCandidatesInColumn;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EstructuraPlanAnualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_build_estructura_crea_los_capitulos_y_grupos_del_documento(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);

        $chapter = $this->candidate($document, 'I. TRABAJO POLÍTICO', [
            'categoria' => 'chapter',
            'nivel' => 'capitulo',
            'orden' => 1,
        ]);

        $this->candidate($document, 'UJC', [
            'categoria' => 'group',
            'nivel' => 'grupo',
            'parent_id' => $chapter->id,
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
            'orden' => 1,
        ]);

        $this->candidate($document, 'PCC', [
            'categoria' => 'group',
            'nivel' => 'grupo',
            'parent_id' => $chapter->id,
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'PCC',
            'orden' => 2,
        ]);

        // Las filas de continuación del documento (texto partido) no son nodos.
        $this->candidate($document, 'continuación del texto anterior', [
            'categoria' => 'group',
            'nivel' => 'grupo',
            'parent_id' => $chapter->id,
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'PCC',
            'orden' => 3,
        ]);

        $construidos = app(BuildEstructuraPlanAnual::class)->build($document);

        $this->assertSame(3, $construidos);
        $this->assertSame(1, EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)->count());
        $this->assertSame(2, EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)->count());

        $nodoCapitulo = EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)->firstOrFail();
        $grupos = $nodoCapitulo->children()->pluck('nombre')->all();

        $this->assertSame(['UJC', 'PCC'], $grupos);
    }

    public function test_build_and_ensure_preserve_two_occurrences_of_the_same_group(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);
        $chapter = $this->candidate($document, 'I. TRABAJO POLÍTICO', [
            'categoria' => 'chapter',
            'nivel' => 'capitulo',
            'orden' => 1,
        ]);

        foreach ([4, 11] as $order) {
            $this->candidate($document, 'PCC', [
                'categoria' => 'group',
                'nivel' => 'grupo',
                'parent_id' => $chapter->id,
                'grupo' => 'I. TRABAJO POLÍTICO',
                'subgrupo' => 'PCC',
                'orden' => $order,
            ]);
        }

        $builder = app(BuildEstructuraPlanAnual::class);
        $builder->build($document);

        $groups = EstructuraPlanAnualNodo::query()
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)
            ->orderBy('orden')
            ->get();

        $this->assertSame([1, 2], $groups->pluck('ocurrencia')->all());
        $this->assertSame(['pcc', 'pcc-2'], $groups->pluck('ruta')->map(
            fn (string $route): string => substr($route, strrpos($route, '/') + 1),
        )->all());

        $builder->build($document);
        $this->assertSame(2, EstructuraPlanAnualNodo::query()
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)
            ->count());

        $plan = $this->plan($user, 2026);
        app(EnsurePlanEstructura::class)->ensure($plan);

        $containers = $plan->actividades()
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)
            ->orderBy('orden')
            ->get();

        $this->assertCount(2, $containers);
        $this->assertSame(['PCC', 'PCC'], $containers->pluck('descripcion')->all());
        $this->assertCount(2, $containers->pluck('estructura_nodo_id')->unique());
        $this->assertSame(0, app(EnsurePlanEstructura::class)->ensure($plan));
    }

    public function test_build_estructura_reconoce_subgrupos_debajo_de_un_grupo(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);

        $chapter = $this->candidate($document, 'I. TRABAJO POLÍTICO', [
            'categoria' => 'chapter',
            'nivel' => 'capitulo',
            'orden' => 1,
        ]);

        $group = $this->candidate($document, 'UJC', [
            'categoria' => 'group',
            'nivel' => 'grupo',
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
            'orden' => 1,
        ]);
        $group->update(['parent_id' => $chapter->id]);

        $subgroup = $this->candidate($document, 'Comité de base', [
            'categoria' => 'group',
            'nivel' => 'a_confirmar',
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
            'orden' => 2,
        ]);
        $subgroup->update(['parent_id' => $group->id]);

        $construidos = app(BuildEstructuraPlanAnual::class)->build($document);

        $this->assertSame(3, $construidos);
        $this->assertSame(1, EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)->count());
        $this->assertSame(1, EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)->count());

        $nodoGrupo = EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)->firstOrFail();
        $nodoSubgrupo = EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_SUBGRUPO)->firstOrFail();

        $this->assertSame('Comité de base', $nodoSubgrupo->nombre);
        $this->assertSame($nodoGrupo->id, $nodoSubgrupo->parent_id);
    }

    public function test_ensure_plan_estructura_materializa_los_contenedores_y_los_reutiliza(): void
    {
        $user = User::factory()->create();
        $plan = $this->plan($user, 2026);

        // El plan ya traía el capítulo de una generación anterior.
        $plan->actividades()->create([
            'descripcion' => 'I. TRABAJO POLÍTICO',
            'nivel' => 'capitulo',
            'estado' => 'pendiente',
            'orden' => 1,
        ]);

        $this->seedEstructura();

        $creados = app(EnsurePlanEstructura::class)->ensure($plan);

        $this->assertSame(1, $creados); // Solo el grupo nuevo.

        $capitulos = $plan->actividades()
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)
            ->get();

        $this->assertCount(1, $capitulos);
        $this->assertTrue($capitulos->first()->solo_lectura);
        $this->assertNotNull($capitulos->first()->estructura_nodo_id);

        $grupo = $plan->actividades()->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)->firstOrFail();
        $this->assertSame($capitulos->first()->id, $grupo->parent_id);

        // Una segunda pasada no duplica nada.
        $this->assertSame(0, app(EnsurePlanEstructura::class)->ensure($plan));
        $this->assertSame(2, $plan->actividades()->count());
    }

    public function test_plan_groups_and_badges_are_scoped_to_their_annual_plan(): void
    {
        $user = $this->administrator();
        $plan = $this->plan($user, 2026);
        $otherPlan = $this->plan($user, 2027);
        $this->seedEstructura();
        $ensure = app(EnsurePlanEstructura::class);
        $ensure->ensure($plan);
        $ensure->ensure($otherPlan);

        $chapterNode = EstructuraPlanAnualNodo::query()
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)
            ->firstOrFail();
        $chapterActivity = $plan->actividades()
            ->where('estructura_nodo_id', $chapterNode->id)
            ->firstOrFail();
        $this->actingAs($user);

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->assertTableActionVisible('crearGrupo', $chapterActivity)
            ->callTableAction('crearGrupo', $chapterActivity, data: ['nombre' => 'Seguimiento'])
            ->assertHasNoTableActionErrors();

        $groupNode = EstructuraPlanAnualNodo::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('nombre', 'Seguimiento')
            ->firstOrFail();
        $groupActivity = $plan->actividades()
            ->where('estructura_nodo_id', $groupNode->id)
            ->firstOrFail();

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->assertTableActionVisible('editarDistintivo', $groupActivity)
            ->callTableAction('editarDistintivo', $groupActivity, data: ['distintivo' => 'Prioritario'])
            ->assertHasNoTableActionErrors();

        $groupActivity->refresh();
        $this->assertSame('Seguimiento', $groupActivity->descripcion);
        $this->assertSame('Prioritario', $groupActivity->distintivo);
        $this->assertSame(0, $otherPlan->actividades()->where('descripcion', 'Seguimiento')->count());
        $this->assertSame(0, EstructuraPlanAnualNodo::query()
            ->where('plan_trabajo_id', $otherPlan->id)
            ->where('nombre', 'Seguimiento')
            ->count());
    }

    public function test_generate_usa_el_plan_destino_elegido_en_lugar_del_del_anio(): void
    {
        $user = $this->administrator();
        $document = $this->document($user);
        $planDestino = $this->plan($user, 2030);
        $otroPlan = $this->plan($user, 2027);

        $this->candidate($document, 'Actividad del plan elegido', ['estado' => ActividadCandidata::ESTADO_APROBADA]);

        $plan = app(GenerateAnnualGeneralPlan::class)->generate($document, $user, $planDestino);

        $this->assertSame($planDestino->id, $plan->id);
        $this->assertSame(1, $planDestino->actividades()->count());
        $this->assertSame(0, $otroPlan->actividades()->count());
    }

    public function test_generate_deja_en_revision_las_actividades_repetidas_en_el_mismo_grupo(): void
    {
        $user = $this->administrator();
        $document = $this->document($user);
        $plan = $this->plan($user, 2026);

        $plan->actividades()->create([
            'descripcion' => 'Reunión del Comité UJC',
            'nivel' => 'actividad',
            'capitulo' => 'I. TRABAJO POLÍTICO',
            'grupo' => 'UJC',
            'subgrupo' => 'UJC',
            'estado' => 'pendiente',
            'orden' => 1,
        ]);

        $candidate = $this->candidate($document, 'Reunión del Comité UJC', [
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
        ]);

        app(GenerateAnnualGeneralPlan::class)->generate($document, $user, $plan);

        $candidate->refresh();

        $this->assertSame(ActividadCandidata::ESTADO_REVISION, $candidate->estado);
        $this->assertStringContainsString('repetida', (string) $candidate->revision_nota);
        $this->assertNull($candidate->actividad_generada_id);
        $this->assertSame(1, $plan->actividades()->count());
    }

    public function test_generate_permite_la_misma_actividad_en_grupos_distintos(): void
    {
        $user = $this->administrator();
        $document = $this->document($user);
        $plan = $this->plan($user, 2026);

        $this->candidate($document, 'Reunión del Comité UJC', [
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
        ]);

        $this->candidate($document, 'Reunión del Comité UJC', [
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'grupo' => 'VI. FUNCIONAMIENTO INTERNO',
            'subgrupo' => 'DIRECCIÓN DE CUADROS',
        ]);

        app(GenerateAnnualGeneralPlan::class)->generate($document, $user, $plan);

        $this->assertSame(2, $plan->actividades()->count());
        $this->assertSame(
            0,
            ActividadCandidata::query()->where('estado', ActividadCandidata::ESTADO_REVISION)->count(),
        );
    }

    public function test_agregar_manual_incorpora_la_actividad_y_detecta_duplicados(): void
    {
        $user = $this->administrator();
        $document = $this->document($user);
        $plan = $this->plan($user, 2026);
        $service = app(GenerateAnnualGeneralPlan::class);

        $primera = $this->candidate($document, 'Inspección de las reservas materiales', [
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
        ]);

        $resultado = $service->agregarManual($primera, $plan, $user);

        $this->assertTrue($resultado['copiada']);
        $this->assertFalse($resultado['revisada']);
        $this->assertSame(1, $plan->actividades()->count());

        $segunda = $this->candidate($document, 'Inspección de las reservas materiales', [
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
        ]);

        $resultado = $service->agregarManual($segunda, $plan, $user);

        $this->assertFalse($resultado['copiada']);
        $this->assertTrue($resultado['revisada']);
        $this->assertSame(ActividadCandidata::ESTADO_REVISION, $segunda->fresh()->estado);
        $this->assertSame(1, $plan->actividades()->count());
    }

    public function test_agregar_manual_asegura_la_estructura_del_plan(): void
    {
        $user = $this->administrator();
        $document = $this->document($user);
        $plan = $this->plan($user, 2026);
        $this->seedEstructura();

        $candidate = $this->candidate($document, 'Actividad sobre la estructura', [
            'estado' => ActividadCandidata::ESTADO_APROBADA,
        ]);

        app(GenerateAnnualGeneralPlan::class)->agregarManual($candidate, $plan, $user);

        $this->assertSame(3, $plan->actividades()->count()); // Capítulo + grupo + actividad.
        $this->assertSame(2, $plan->actividades()->where('solo_lectura', true)->count());
    }

    public function test_search_candidates_by_column_ignores_accents_and_uses_the_chosen_column(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);

        $refineria = $this->candidate($document, 'Inspección en la Refinería Hermanos Díaz', [
            'lugar_fuente' => 'Refinería Hermanos Díaz',
        ]);

        $this->candidate($document, 'Reunión del Consejo de Dirección', [
            'lugar_fuente' => 'MaryTierra',
        ]);

        $search = app(SearchCandidatesInColumn::class);

        $porActividad = $search->buscar($document, 'actividad', 'refineria');
        $this->assertCount(1, $porActividad);
        $this->assertTrue($porActividad->pluck('id')->contains($refineria->id));

        $porLugar = $search->buscar($document, 'lugar_fuente', 'REFINERIA');
        $this->assertCount(1, $porLugar);

        $sinResultados = $search->buscar($document, 'lugar_fuente', 'reunion');
        $this->assertCount(0, $sinResultados);
    }

    public function test_preview_devuelve_el_texto_del_documento_linea_por_linea(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $document = $this->document($user, ['archivo_path' => 'documentos-planificacion/fuente.csv']);

        Storage::disk('local')->put(
            'documentos-planificacion/fuente.csv',
            "ACTIVIDADES | LUGAR\nInspección de tanques | Refinería Hermanos Díaz\n",
        );

        $preview = app(DocumentPreviewText::class)->previsualizar($document);

        $this->assertTrue($preview['disponible']);
        $this->assertNotEmpty($preview['lineas']);
        $this->assertStringContainsString('Inspección de tanques', implode("\n", $preview['lineas']));
    }

    public function test_edit_page_muestra_la_estructura_fija_aunque_el_plan_no_tenga_actividades(): void
    {
        $user = $this->administrator();
        $plan = $this->plan($user, 2026);
        $this->seedEstructura();

        $this->actingAs($user);

        Livewire::test(EditPlanAnualGeneral::class, ['record' => $plan->getKey()])
            ->assertSuccessful();

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords($plan->actividades()->get())
            ->assertSeeText('I. TRABAJO POLÍTICO')
            ->assertSeeText('UJC');
    }

    public function test_estructura_es_de_solo_lectura_en_el_relation_manager(): void
    {
        $user = $this->administrator();
        $plan = $this->plan($user, 2026);
        $this->seedEstructura();
        app(EnsurePlanEstructura::class)->ensure($plan);

        $contenedor = $plan->actividades()->where('solo_lectura', true)->firstOrFail();

        $plan->actividades()->create([
            'descripcion' => 'Actividad editable del plan',
            'nivel' => 'actividad',
            'estado' => 'pendiente',
            'parent_id' => $contenedor->id,
            'orden' => 1,
        ]);

        $editable = $plan->actividades()->where('solo_lectura', false)->firstOrFail();

        $this->actingAs($user);

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->assertTableActionHidden('edit', $contenedor)
            ->assertTableActionHidden('delete', $contenedor)
            ->assertTableActionVisible('edit', $editable);
    }

    public function test_relation_manager_agrega_una_actividad_en_el_subgrupo_elegido(): void
    {
        $user = $this->administrator();
        $plan = $this->plan($user, 2026);
        $this->seedEstructura();
        app(EnsurePlanEstructura::class)->ensure($plan);

        $capitulo = EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)->firstOrFail();
        $grupo = EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)->firstOrFail();

        $this->actingAs($user);

        Livewire::test(ActividadesRelationManager::class, [
            'ownerRecord' => $plan,
            'pageClass' => EditPlanAnualGeneral::class,
        ])
            ->callTableAction('agregarActividad', data: [
                'capitulo_id' => $capitulo->id,
                'grupo_id' => $grupo->id,
                'descripcion' => 'Actividad nueva del subgrupo',
                'estado' => 'pendiente',
            ])
            ->assertHasNoTableActionErrors();

        $actividad = Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('descripcion', 'Actividad nueva del subgrupo')
            ->firstOrFail();

        $contenedor = Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('estructura_nodo_id', $grupo->id)
            ->firstOrFail();

        $this->assertSame($contenedor->id, $actividad->parent_id);
        $this->assertSame($grupo->id, $actividad->estructura_nodo_id);
        $this->assertFalse($actividad->solo_lectura);
    }

    public function test_preview_page_renders_and_migrates_search_matches(): void
    {
        Storage::fake('local');

        $user = $this->administrator();
        $document = $this->document($user, [
            'archivo_path' => 'documentos-planificacion/fuente.csv',
            'mime_type' => 'text/csv',
        ]);

        Storage::disk('local')->put(
            'documentos-planificacion/fuente.csv',
            "ACTIVIDADES | LUGAR\nInspección de tanques | Refinería Hermanos Díaz\nReunión del Consejo | MaryTierra\nTarea con <script>alert(1)</script> | Lugar\n",
        );

        $candidate = $this->candidate($document, 'Inspección de tanques', [
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'lugar_fuente' => 'Refinería Hermanos Díaz',
        ]);

        $plan = $this->plan($user, 2026);
        $this->actingAs($user);

        Livewire::test(ViewDocumentoPlanificacion::class, [
            'record' => $document->getKey(),
        ])
            ->assertSuccessful()
            ->assertSeeText('Previsualización del documento')
            ->set('busqueda', 'tanques')
            ->assertSeeText('Inspección de tanques')
            // La búsqueda ignora acentos y el resaltado también.
            ->set('busqueda', 'refineria')
            ->assertSeeText('Refinería Hermanos Díaz')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->set('busqueda', 'tanques')
            ->set('plan_destino_id', $plan->id)
            ->call('migrarCoincidencias');

        $this->assertSame(1, $plan->actividades()->count());
        $this->assertSame(ActividadCandidata::ESTADO_GENERADA, $candidate->fresh()->estado);
    }

    public function test_agregar_manual_cuelga_la_actividad_en_el_grupo_de_donde_nace(): void
    {
        $user = $this->administrator();
        $document = $this->document($user);
        $plan = $this->plan($user, 2026);
        $this->seedEstructura();
        app(EnsurePlanEstructura::class)->ensure($plan);

        $grupo = EstructuraPlanAnualNodo::query()
            ->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)
            ->where('nombre', 'UJC')
            ->firstOrFail();

        $candidate = $this->candidate($document, 'Actividad suelta de la UJC', [
            'categoria' => 'activity',
            'nivel' => 'actividad',
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
        ]);

        $resultado = app(GenerateAnnualGeneralPlan::class)->agregarManual($candidate, $plan, $user);

        $this->assertTrue($resultado['copiada']);

        $actividad = $plan->actividades()
            ->where('descripcion', 'Actividad suelta de la UJC')
            ->firstOrFail();

        $contenedor = Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('estructura_nodo_id', $grupo->id)
            ->firstOrFail();

        $this->assertSame($contenedor->id, $actividad->parent_id);
    }

    public function test_migrar_una_coincidencia_deja_la_actividad_dentro_de_su_grupo(): void
    {
        $user = $this->administrator();
        $document = $this->document($user);
        $plan = $this->plan($user, 2026);
        $this->seedEstructura();
        app(EnsurePlanEstructura::class)->ensure($plan);

        $candidate = $this->candidate($document, 'Inspección de las reservas materiales', [
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
            'seleccionada' => false,
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
        ]);

        $this->actingAs($user);

        Livewire::test(ViewDocumentoPlanificacion::class, [
            'record' => $document->getKey(),
        ])
            ->set('busqueda', 'reservas materiales')
            ->set('columna', 'actividad')
            ->set('plan_destino_id', $plan->id)
            ->call('migrarCoincidencias');

        $contenedor = Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->where('estructura_nodo_id', EstructuraPlanAnualNodo::query()
                ->where('nombre', 'UJC')
                ->value('id'))
            ->firstOrFail();

        $actividad = $plan->actividades()
            ->where('descripcion', 'Inspección de las reservas materiales')
            ->firstOrFail();

        $this->assertSame($contenedor->id, $actividad->parent_id);
        $this->assertSame(ActividadCandidata::ESTADO_GENERADA, $candidate->fresh()->estado);
    }

    public function test_agregar_manual_conserva_los_dias_de_la_actividad(): void
    {
        $user = $this->administrator();
        $document = $this->document($user);
        $plan = $this->plan($user, 2026);

        $candidate = $this->candidate($document, 'Inspección con fechas', [
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
            'hora_inicio' => '09:00',
            'hora_fin' => '10:30',
        ]);

        $candidate->ocurrencias()->create([
            'mes' => 3,
            'dia_inicio' => 12,
            'dia_fin' => 14,
            'texto_original' => '12-14',
            'orden' => 1,
        ]);

        $resultado = app(GenerateAnnualGeneralPlan::class)->agregarManual($candidate, $plan, $user);

        $this->assertTrue($resultado['copiada']);

        $ocurrencia = $plan->actividades()
            ->where('descripcion', 'Inspección con fechas')
            ->firstOrFail()
            ->ocurrencias()
            ->firstOrFail();

        $this->assertSame('2026-03-12', $ocurrencia->fecha_inicio->toDateString());
        $this->assertSame('2026-03-14', $ocurrencia->fecha_fin->toDateString());
    }

    public function test_agregar_manual_no_duplica_una_actividad_ya_generada(): void
    {
        $user = $this->administrator();
        $document = $this->document($user);
        $plan = $this->plan($user, 2026);
        $service = app(GenerateAnnualGeneralPlan::class);

        $candidate = $this->candidate($document, 'Actividad única', [
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
        ]);

        $service->agregarManual($candidate, $plan, $user);
        $resultado = $service->agregarManual($candidate->fresh(), $plan, $user);

        $this->assertFalse($resultado['copiada']);
        $this->assertFalse($resultado['revisada']);
        $this->assertSame(1, $plan->actividades()->where('descripcion', 'Actividad única')->count());
    }

    private function administrator(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);

        foreach ([
            'view_any_plan_trabajo',
            'update_plan_trabajo',
            'view_any_actividad_candidata',
            'update_actividad_candidata',
            'view_any_documento_planificacion',
        ] as $permission) {
            Permission::query()->firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function plan(User $user, int $anio): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'ambito' => PlanTrabajo::AMBITO_ENTIDAD,
            'anio' => $anio,
            'mes' => null,
            'usuario_id' => $user->id,
            'area_id' => null,
            'estado' => 'borrador',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function document(User $user, array $overrides = []): DocumentoPlanificacion
    {
        return DocumentoPlanificacion::query()->create(array_merge([
            'subido_por' => $user->id,
            'nombre' => 'Plan CUPET',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 2048,
            'anio' => 2026,
            'estado' => DocumentoPlanificacion::ESTADO_REVISION,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function candidate(DocumentoPlanificacion $document, string $actividad, array $overrides = []): ActividadCandidata
    {
        return ActividadCandidata::query()->create(array_merge([
            'documento_planificacion_id' => $document->id,
            'objetivo' => '',
            'actividad' => $actividad,
            'categoria' => 'activity',
            'nivel' => 'actividad',
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
            'seleccionada' => true,
            'contenido_hash' => hash('sha256', $actividad.'-'.$document->id.'-'.mt_rand()),
        ], $overrides));
    }

    /**
     * Estructura mínima: un capítulo con un grupo, tal como sale del CUPET.
     */
    private function seedEstructura(): void
    {
        $capitulo = EstructuraPlanAnualNodo::query()->create([
            'nivel' => EstructuraPlanAnualNodo::NIVEL_CAPITULO,
            'nombre' => 'I. TRABAJO POLÍTICO',
            'clave' => 'capitulo-i',
            'orden' => 1,
            'ruta' => 'capitulo-i-trabajo-politico',
            'activo' => true,
        ]);

        EstructuraPlanAnualNodo::query()->create([
            'parent_id' => $capitulo->id,
            'nivel' => EstructuraPlanAnualNodo::NIVEL_GRUPO,
            'nombre' => 'UJC',
            'clave' => 'grupo-ujc',
            'orden' => 1,
            'ruta' => 'capitulo-i-trabajo-politico/grupo-ujc',
            'activo' => true,
        ]);
    }
}
