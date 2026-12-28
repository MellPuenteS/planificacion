<?php

namespace Tests\Feature\Services;

use App\Models\ActividadCandidata;
use App\Models\Chumano\Area;
use App\Models\DocumentoPlanificacion;
use App\Models\User;
use App\Services\StoreActivityCandidates;
use App\Services\StructuredActivityParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreActivityCandidatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_persists_tree_fields_occurrences_and_warnings(): void
    {
        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan anual',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);
        $rows = [
            $this->workbookRow(1, [
                'No', 'ACTIVIDADES', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic',
                'HORA', 'LUGAR', 'DIRIGE', 'PARTICIPANTES',
            ]),
            $this->workbookRow(2, ['', 'I. PLAN DE TRABAJO']),
            $this->workbookRow(3, ['', 'UJC']),
            $this->workbookRow(4, [
                '1', 'Reunión del comité', '10-11, 23', '31', '', '', '', '', '', '', '', '', '', '',
                '09:00', 'Salón', 'Secretaria, Presidente', 'Miembros, invitados',
            ]),
            $this->workbookRow(5, [
                '', 'Visita a MaryTierra', '', '12, 15', '', '', '', '', '', '', '', '', '', '',
                '0.375', 'MaryTierra', 'Especialista', 'Equipo técnico',
            ]),
        ];

        $activities = app(StructuredActivityParser::class)->parseSpreadsheet($rows, $document->anio);
        $stored = app(StoreActivityCandidates::class)->store($document, $activities);
        $chapter = ActividadCandidata::query()->where('categoria', 'chapter')->firstOrFail();
        $group = ActividadCandidata::query()->where('actividad', 'UJC')->firstOrFail();
        $committee = ActividadCandidata::query()->where('actividad', 'Reunión del comité')->firstOrFail();
        $unnumbered = ActividadCandidata::query()->where('actividad', 'Visita a MaryTierra')->firstOrFail();

        $this->assertSame(4, $stored);
        $this->assertSame($chapter->id, $group->parent_id);
        $this->assertSame($group->id, $committee->parent_id);
        $this->assertSame($group->id, $unnumbered->parent_id);
        $this->assertSame('S/N-5', $unnumbered->numero_fuente);
        $this->assertSame('09:00', substr((string) $committee->hora_inicio, 0, 5));
        $this->assertSame('Secretaria, Presidente', $committee->dirige_texto);
        $this->assertSame('Miembros, invitados', $committee->participantes_texto);
        $this->assertFalse($committee->seleccionada);
        $this->assertSame('no', $committee->seleccion);
        $this->assertSame(2, $committee->ocurrencias()->count());
        $this->assertSame(2, $unnumbered->ocurrencias()->count());
        $this->assertDatabaseHas('candidata_ocurrencias', [
            'actividad_candidata_id' => $committee->id,
            'mes' => 1,
            'dia_inicio' => 10,
            'dia_fin' => 11,
            'texto_original' => '10-11',
        ]);
        $this->assertNotEmpty($committee->fresh()->alertas_importacion);
    }

    public function test_a_keyword_matching_a_group_selects_its_descendant_as_parent_selected(): void
    {
        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan anual',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'UJC',
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->workbookRow(2, ['', 'I. PLAN DE TRABAJO']),
            $this->workbookRow(3, ['', 'UJC']),
            $this->workbookRow(4, ['1', 'Reunión del comité']),
        ];

        app(StoreActivityCandidates::class)->store(
            $document,
            app(StructuredActivityParser::class)->parseSpreadsheet($rows, $document->anio),
        );

        $group = ActividadCandidata::query()->where('actividad', 'UJC')->firstOrFail();
        $activity = ActividadCandidata::query()->where('actividad', 'Reunión del comité')->firstOrFail();

        $this->assertTrue($group->seleccionada);
        $this->assertSame('auto', $group->seleccion);
        $this->assertTrue($activity->seleccionada);
        $this->assertSame('por_padre', $activity->seleccion);
    }

    public function test_area_aliases_match_department_variants_inside_the_area_filter(): void
    {
        $area = Area::query()->create([
            'name' => 'Entidad Central',
            'description' => 'Área de prueba',
        ]);
        $area->aliases()->create(['alias' => 'Mary Tierra']);

        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan anual',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'area_filter_ids' => [(string) $area->id],
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->workbookRow(2, ['', 'I. PLAN DE TRABAJO']),
            $this->workbookRow(3, ['', 'UJC']),
            $this->workbookRow(4, ['1', 'Visita a la entidad']),
        ];
        $activities = app(StructuredActivityParser::class)->parseSpreadsheet($rows, $document->anio);
        $activityRow = array_search('Visita a la entidad', array_column($activities, 'activity'), true);
        $activities[$activityRow]['department'] = 'Mary Tierra';

        app(StoreActivityCandidates::class)->store($document, $activities);

        $candidate = ActividadCandidata::query()->where('actividad', 'Visita a la entidad')->firstOrFail();
        $this->assertSame($area->id, $candidate->area_id);
        $this->assertSame(ActividadCandidata::ESTADO_PENDIENTE, $candidate->estado);
    }

    public function test_keyword_matching_ignores_spacing_variants(): void
    {
        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan anual',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'MaryTierra',
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->workbookRow(2, ['', 'I. PLAN DE TRABAJO']),
            $this->workbookRow(3, ['', 'UJC']),
            $this->workbookRow(4, ['1', 'Visita a Mary Tierra']),
        ];

        app(StoreActivityCandidates::class)->store(
            $document,
            app(StructuredActivityParser::class)->parseSpreadsheet($rows, $document->anio),
        );

        $candidate = ActividadCandidata::query()->where('actividad', 'Visita a Mary Tierra')->firstOrFail();
        $this->assertTrue($candidate->seleccionada);
        $this->assertSame('auto', $candidate->seleccion);
    }

    public function test_multiple_keywords_select_activities_matching_any_of_them(): void
    {
        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan anual',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'Álamo, marytierra;',
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);
        // Dos sucursales distintas del grupo: la primera palabra coincide
        // directa en una actividad y la segunda solo en el título del grupo.
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->workbookRow(2, ['', 'I. PLAN DE TRABAJO']),
            $this->workbookRow(3, ['', 'Sucursal Álamos']),
            $this->workbookRow(4, ['1', 'Reunión del comité']),
            $this->workbookRow(5, ['', 'Sucursal MaryTierra']),
            $this->workbookRow(6, ['2', 'Visita a la comunidad']),
        ];

        app(StoreActivityCandidates::class)->store(
            $document,
            app(StructuredActivityParser::class)->parseSpreadsheet($rows, $document->anio),
        );

        $alamoGroup = ActividadCandidata::query()->where('actividad', 'Sucursal Álamos')->firstOrFail();
        $alamoActivity = ActividadCandidata::query()->where('actividad', 'Reunión del comité')->firstOrFail();
        $maryGroup = ActividadCandidata::query()->where('actividad', 'Sucursal MaryTierra')->firstOrFail();
        $maryActivity = ActividadCandidata::query()->where('actividad', 'Visita a la comunidad')->firstOrFail();

        // La palabra «Álamo» coincide directa en el grupo: arrastra su
        // descendiente como por_padre (regla 3.2).
        $this->assertTrue($alamoGroup->seleccionada);
        $this->assertSame('auto', $alamoGroup->seleccion);
        $this->assertTrue($alamoActivity->seleccionada);
        $this->assertSame('por_padre', $alamoActivity->seleccion);
        // La palabra «marytierra» coincide directa en el grupo (sin espacio,
        // como se escribiría en la casilla) y arrastra a su actividad.
        $this->assertTrue($maryGroup->seleccionada);
        $this->assertSame('auto', $maryGroup->seleccion);
        $this->assertTrue($maryActivity->seleccionada);
        $this->assertSame('por_padre', $maryActivity->seleccion);
    }

    public function test_exclusion_reason_lists_every_keyword_when_none_matches(): void
    {
        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan anual',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'Álamo, MaryTierra',
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->workbookRow(2, ['', 'I. PLAN DE TRABAJO']),
            $this->workbookRow(3, ['', 'Sucursal Central']),
            $this->workbookRow(4, ['1', 'Revisar contratos']),
        ];

        app(StoreActivityCandidates::class)->store(
            $document,
            app(StructuredActivityParser::class)->parseSpreadsheet($rows, $document->anio),
        );

        $this->assertDatabaseHas('actividades_candidatas', [
            'actividad' => 'Revisar contratos',
            'seleccionada' => false,
            'estado' => ActividadCandidata::ESTADO_EXCLUIDA,
            'motivo_exclusion' => 'No se encontró ninguna de las palabras clave «Álamo», «MaryTierra» en el contenido.',
        ]);
    }

    public function test_confidential_policy_stores_only_matches_and_their_ancestors(): void
    {
        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan confidencial',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'MaryTierra',
            'guardar_solo_coincidencias' => true,
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->workbookRow(2, ['', 'I. PLAN DE TRABAJO']),
            $this->workbookRow(3, ['', 'UJC']),
            $this->workbookRow(4, ['1', 'Reunión del comité']),
            $this->workbookRow(5, ['', 'Sucursal MaryTierra']),
            $this->workbookRow(6, ['', 'Visita a la comunidad', '12']),
            $this->workbookRow(7, ['', 'II. PLAN ECONÓMICO']),
            $this->workbookRow(8, ['', 'Finanzas']),
            $this->workbookRow(9, ['', 'Revisar contratos', '5']),
        ];

        $stored = app(StoreActivityCandidates::class)->store(
            $document,
            app(StructuredActivityParser::class)->parseSpreadsheet($rows, $document->anio),
        );

        // Solo se guardan el capítulo contenedor, el grupo que coincide y su
        // actividad. El resto del plan no llega a la base de datos.
        $this->assertSame(3, $stored);
        $this->assertSame(3, ActividadCandidata::query()->where('documento_planificacion_id', $document->id)->count());

        $this->assertDatabaseHas('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'I. PLAN DE TRABAJO',
        ]);
        $this->assertDatabaseHas('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Sucursal MaryTierra',
            'seleccionada' => true,
        ]);
        $this->assertDatabaseHas('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Visita a la comunidad',
            'seleccion' => 'por_padre',
        ]);
        $this->assertDatabaseMissing('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Reunión del comité',
        ]);
        $this->assertDatabaseMissing('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'UJC',
        ]);
        $this->assertDatabaseMissing('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'II. PLAN ECONÓMICO',
        ]);
        $this->assertDatabaseMissing('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Revisar contratos',
        ]);

        // La estructura del árbol se conserva entre las filas guardadas.
        $chapter = ActividadCandidata::query()->where('actividad', 'I. PLAN DE TRABAJO')->firstOrFail();
        $group = ActividadCandidata::query()->where('actividad', 'Sucursal MaryTierra')->firstOrFail();
        $activity = ActividadCandidata::query()->where('actividad', 'Visita a la comunidad')->firstOrFail();

        $this->assertSame($chapter->id, $group->parent_id);
        $this->assertSame($group->id, $activity->parent_id);
    }

    /**
     * @param  list<string>  $cells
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
}
