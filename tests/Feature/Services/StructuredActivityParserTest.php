<?php

namespace Tests\Feature\Services;

use App\Services\StructuredActivityParser;
use RuntimeException;
use Tests\TestCase;

class StructuredActivityParserTest extends TestCase
{
    public function test_it_extracts_labeled_activity_fields_and_months_in_spanish(): void
    {
        $text = implode("\n", [
            'Objetivo estratégico: Garantizar la estabilidad tecnológica',
            'Área: Informática',
            'Actividad: Mantenimiento preventivo de servidores',
            'Responsable: Especialista de Informática',
            'Fecha: Marzo 2027',
            'Indicador: Disponibilidad de servicios',
            'Recursos: Herramientas de monitoreo',
            'Observaciones: Coordinar con el equipo técnico',
            'Estratégica: Sí',
            'Tarea: Probar la recuperación de respaldos',
            'Fecha: 2027-04-15',
        ]);

        $activities = app(StructuredActivityParser::class)->parse($text, 2027);

        $this->assertSame(2, count($activities));
        $this->assertSame('activity', $activities[0]['category']);
        $this->assertSame('Garantizar la estabilidad tecnológica', $activities[0]['objective']);
        $this->assertSame('Informática', $activities[0]['department']);
        $this->assertSame('2027-03', $activities[0]['period']);
        $this->assertSame('Disponibilidad de servicios', $activities[0]['indicator']);
        $this->assertTrue($activities[0]['is_strategic']);
        $this->assertSame('task', $activities[1]['category']);
        $this->assertSame('2027-04-15', $activities[1]['start_date']);
        $this->assertSame('2027-04-15', $activities[1]['end_date']);
        $this->assertFalse($activities[1]['is_strategic']);
    }

    public function test_it_extracts_rows_from_a_pipe_delimited_table(): void
    {
        $text = implode("\n", [
            'Objetivo | Actividad | Responsable | Fecha de cumplimiento | Indicador',
            '--- | --- | --- | --- | ---',
            'Mejorar servicios | Actualizar servidores | Informática | 15/03/2027 | Servidores actualizados',
        ]);

        $activities = app(StructuredActivityParser::class)->parse($text, 2027);

        $this->assertSame(1, count($activities));
        $this->assertSame('Actualizar servidores', $activities[0]['activity']);
        $this->assertSame('2027-03-15', $activities[0]['start_date']);
        $this->assertSame('Servidores actualizados', $activities[0]['indicator']);
    }

    public function test_it_rebuilds_xlsx_hierarchy_and_inherits_parent_context(): void
    {
        $rows = [
            [
                'sheet' => 'xl/worksheets/sheet1.xml',
                'row_number' => 1,
                'cells' => ['No.', 'Actividad'],
            ],
            $this->spreadsheetRow(2, '', 'I. TRABAJO POLÍTICO Y DE ORGANIZACIÓN DEL PARTIDO', ''),
            $this->spreadsheetRow(3, '', 'UJC', ''),
            $this->spreadsheetRow(7, '2', 'Reunión del Comité UJC', 'Mary Tierra'),
            $this->spreadsheetRow(8, '2.1', 'Comprar café para la reunión', ''),
            $this->spreadsheetRow(9, '3', 'Revisar contratos', 'Oficina central'),
        ];

        $activities = app(StructuredActivityParser::class)->parseSpreadsheet($rows, 2027);
        $activityRows = array_values(array_filter(
            $activities,
            static fn (array $activity): bool => in_array($activity['category'], ['activity', 'task'], true),
        ));

        $this->assertSame(3, count($activityRows));
        $this->assertSame('I. TRABAJO POLÍTICO Y DE ORGANIZACIÓN DEL PARTIDO', $activityRows[0]['group']);
        $this->assertSame('UJC', $activityRows[0]['subgroup']);
        $this->assertSame('2', $activityRows[0]['source_number']);
        $this->assertSame('Reunión del Comité UJC', $activityRows[1]['parent_activity']);
        $this->assertSame('2.1', $activityRows[1]['source_number']);
        $this->assertSame('Mary Tierra', $activityRows[1]['place']);
        $this->assertSame('Oficina central', $activityRows[2]['place']);
    }

    public function test_it_parses_the_uploaded_workbook_using_its_header_columns_and_nested_numbers(): void
    {
        $rows = [
            $this->workbookRow(1, ['ID', 'No', 'ACTIVIDADES', '', '', '', '', '', '', '', '', '', '', '', '', 'HORA', 'LUGAR']),
            $this->workbookRow(3, ['1', 'I. TRABAJO POLÍTICO', '']),
            $this->workbookRow(4, ['2', 'PCC', '']),
            $this->workbookRow(5, ['3', '2', 'Reunión del Comité Central', '', '', '', '', '', '', '', '', '', '', '', '', '09:00', 'Refinería Hermanos Díaz']),
            $this->workbookRow(6, ['', '2.4', 'Preparación de la reunión', '', '', '', '', '', '', '', '', '', '', '', '', '11:00', '']),
            $this->workbookRow(7, ['', '2.4.1', 'Confirmar participantes']),
        ];

        $activities = app(StructuredActivityParser::class)->parseSpreadsheet($rows, 2027);
        $activityRows = array_values(array_filter(
            $activities,
            static fn (array $activity): bool => in_array($activity['category'], ['activity', 'task'], true),
        ));

        $this->assertSame(3, count($activityRows));
        $this->assertSame('I. TRABAJO POLÍTICO', $activityRows[0]['group']);
        $this->assertSame('PCC', $activityRows[0]['subgroup']);
        $this->assertSame('2', $activityRows[0]['source_number']);
        $this->assertSame('Reunión del Comité Central', $activityRows[0]['activity']);
        $this->assertSame('Refinería Hermanos Díaz', $activityRows[0]['place']);
        $this->assertSame('2.4', $activityRows[1]['source_number']);
        $this->assertSame('Reunión del Comité Central', $activityRows[1]['parent_activity']);
        $this->assertSame('Refinería Hermanos Díaz', $activityRows[1]['place']);
        $this->assertSame('2.4.1', $activityRows[2]['source_number']);
        $this->assertSame('Preparación de la reunión', $activityRows[2]['parent_activity']);
        $this->assertSame('Refinería Hermanos Díaz', $activityRows[2]['place']);
    }

    public function test_it_preserves_month_occurrences_hours_and_unnumbered_activities_from_xlsx(): void
    {
        $rows = [
            $this->workbookRow(1, [
                'No', 'ACTIVIDADES', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun ', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic',
                'HORA', 'LUGAR', 'DIRIGE', 'PARTICIPANTES',
            ]),
            $this->workbookRow(2, ['', 'I. PLAN DE TRABAJO']),
            $this->workbookRow(3, ['', 'UJC']),
            $this->workbookRow(4, [
                '1', 'Reunión del comité', '10-11, 23', '31', '', '', '', '', '', '', '', '', '', '',
                '09:00 - 10:30', 'Salón', 'Secretaria, Presidente', 'Miembros, invitados',
            ]),
            $this->workbookRow(5, [
                '', 'Visita a MaryTierra', '', '12, 15', '', '', '', '', '', '', '', '', '', '',
                '0.375', 'MaryTierra', 'Especialista', 'Equipo técnico',
            ]),
        ];

        $activities = app(StructuredActivityParser::class)->parseSpreadsheet($rows, 2027);
        $committee = collect($activities)->firstWhere('activity', 'Reunión del comité');
        $unnumbered = collect($activities)->firstWhere('activity', 'Visita a MaryTierra');

        $this->assertSame(4, count($activities));
        $this->assertSame('10-11', $committee['occurrences'][0]['original_text']);
        $this->assertSame(10, $committee['occurrences'][0]['day_start']);
        $this->assertSame(11, $committee['occurrences'][0]['day_end']);
        $this->assertSame(2, count($committee['occurrences']));
        $this->assertSame('09:00', $committee['time_start']);
        $this->assertSame('10:30', $committee['time_end']);
        $this->assertSame('Secretaria, Presidente', $committee['leader']);
        $this->assertSame('Miembros, invitados', $committee['participants']);
        $this->assertSame('S/N-5', $unnumbered['source_number']);
        $this->assertSame(2, count($unnumbered['occurrences']));
        $this->assertSame('09:00', $unnumbered['time_start']);
        $this->assertNotEmpty($committee['import_warnings']);
        $this->assertNotSame($committee['route'], $unnumbered['route']);
    }

    public function test_it_flags_an_ambiguous_numbered_heading_without_aborting_the_workbook(): void
    {
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->workbookRow(2, ['2. Actividad de Control de la SI', '']),
            $this->workbookRow(3, ['1', 'Revisar el cumplimiento']),
        ];

        $activities = app(StructuredActivityParser::class)->parseSpreadsheet($rows, 2027);

        $ambiguousHeading = collect($activities)->firstWhere('activity', '2. Actividad de Control de la SI');
        $this->assertSame('group', $ambiguousHeading['category']);
        $this->assertNotEmpty($ambiguousHeading['import_warnings']);
        $this->assertSame('Revisar el cumplimiento', $activities[1]['activity']);
    }

    public function test_it_extracts_rows_from_a_fixed_width_pdf_table(): void
    {
        $text = implode("\n", [
            'Objetivo      Actividad      Responsable      Fecha',
            'Mejorar servicios      Actualizar servidores      Informática      Marzo 2027',
        ]);

        $activities = app(StructuredActivityParser::class)->parse($text, 2027);

        $this->assertSame(1, count($activities));
        $this->assertSame('Actualizar servidores', $activities[0]['activity']);
        $this->assertSame('Informática', $activities[0]['responsible']);
        $this->assertSame('2027-03', $activities[0]['period']);
    }

    public function test_it_marks_informational_rows_as_notes(): void
    {
        $text = implode("\n", [
            'Actividad: Actualizar servidores',
            'Nota: Actividad informativa, sin acción pendiente',
        ]);

        $activities = app(StructuredActivityParser::class)->parse($text, 2027);

        $this->assertSame('note', $activities[0]['category']);
        $this->assertSame('Actividad informativa, sin acción pendiente', $activities[0]['observations']);
    }

    public function test_it_reports_unrecognized_document_structure(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No se encontraron actividades.');

        app(StructuredActivityParser::class)->parse('Solo contiene texto informativo.', 2027);
    }

    public function test_it_rejects_unrecognized_dates_instead_of_guessing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No se pudo interpretar la fecha');

        app(StructuredActivityParser::class)->parse(
            "Actividad: Actualizar servidores\nFecha: cuando sea posible",
            2027,
        );
    }

    public function test_it_uses_visual_style_to_nest_a_consecutive_heading_under_the_chapter(): void
    {
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->styledRow(2, ['', 'I. TRABAJO POLÍTICO'], ['bold' => true, 'font_size' => 16.0, 'fill' => null], 'A2:R2', 18),
            $this->styledRow(3, ['', 'UJC'], ['bold' => false, 'font_size' => 12.0, 'fill' => null]),
            $this->workbookRow(4, ['1', 'Reunión del comité']),
        ];

        $activities = app(StructuredActivityParser::class)->parseSpreadsheet($rows, 2027);
        $chapter = collect($activities)->firstWhere('category', 'chapter');
        $group = collect($activities)->firstWhere('activity', 'UJC');
        $activityRows = array_values(array_filter(
            $activities,
            static fn (array $activity): bool => in_array($activity['category'], ['activity', 'task'], true),
        ));

        $this->assertSame('grupo', $group['level']);
        $this->assertSame($chapter['route'], $group['parent_route']);
        $this->assertSame('UJC', $activityRows[0]['subgroup']);
        $this->assertSame([], $group['import_warnings']);
    }

    public function test_it_keeps_consecutive_headings_as_siblings_when_their_styles_match(): void
    {
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->styledRow(2, ['', 'I. PRIMER CAPÍTULO'], ['bold' => true, 'font_size' => 16.0, 'fill' => null]),
            $this->styledRow(3, ['', 'II. SEGUNDO CAPÍTULO'], ['bold' => true, 'font_size' => 16.0, 'fill' => null]),
            $this->workbookRow(4, ['1', 'Actividad del segundo capítulo']),
        ];

        $activities = app(StructuredActivityParser::class)->parseSpreadsheet($rows, 2027);
        $secondChapter = collect($activities)->firstWhere('activity', 'II. SEGUNDO CAPÍTULO');

        $this->assertSame('chapter', $secondChapter['category']);
        $this->assertSame('capitulo', $secondChapter['level']);
        $this->assertNull($secondChapter['parent_route']);
    }

    public function test_it_flags_a_third_heading_level_as_to_confirm_instead_of_aborting(): void
    {
        $rows = [
            $this->workbookRow(1, ['No', 'ACTIVIDADES']),
            $this->styledRow(2, ['', 'I. TRABAJO POLÍTICO'], ['bold' => true, 'font_size' => 16.0, 'fill' => null]),
            $this->styledRow(3, ['', 'UJC'], ['bold' => true, 'font_size' => 13.0, 'fill' => null]),
            $this->styledRow(4, ['', 'Comité provincial'], ['bold' => false, 'font_size' => 11.0, 'fill' => null]),
            $this->workbookRow(5, ['1', 'Reunión']),
        ];

        $activities = app(StructuredActivityParser::class)->parseSpreadsheet($rows, 2027);
        $thirdLevel = collect($activities)->firstWhere('activity', 'Comité provincial');

        $this->assertSame('a_confirmar', $thirdLevel['level']);
        $this->assertNotEmpty($thirdLevel['import_warnings']);
    }

    /**
     * @param  list<string>  $cells
     * @param  array{bold: bool, font_size: float|null, fill: string|null}  $style
     * @return array<string, mixed>
     */
    private function styledRow(int $rowNumber, array $cells, array $style, ?string $mergedRange = null, int $mergedSpan = 1): array
    {
        return [
            'sheet' => 'xl/worksheets/sheet1.xml',
            'row_number' => $rowNumber,
            'cells' => $cells,
            'merged_range' => $mergedRange,
            'merged_span' => $mergedSpan,
            'style' => $style,
        ];
    }

    /**
     * @return array{sheet: string, row_number: int, cells: list<string>}
     */
    private function spreadsheetRow(int $rowNumber, string $number, string $activity, string $place): array
    {
        $cells = array_fill(0, 16, '');
        $cells[0] = $number;
        $cells[1] = $activity;
        $cells[15] = $place;

        return [
            'sheet' => 'xl/worksheets/sheet1.xml',
            'row_number' => $rowNumber,
            'cells' => $cells,
        ];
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
