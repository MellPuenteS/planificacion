<?php

namespace Tests\Feature\Services;

use App\Models\DocumentoPlanificacion;
use App\Models\User;
use App\Services\BuildImportReport;
use App\Services\StoreActivityCandidates;
use App\Services\StructuredActivityParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuildImportReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_summarizes_headings_activities_occurrences_and_row_warnings(): void
    {
        $document = $this->document();
        $rows = [
            $this->workbookRow(1, [
                'No', 'ACTIVIDADES', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic',
                'HORA', 'LUGAR', 'DIRIGE', 'PARTICIPANTES',
            ]),
            $this->workbookRow(2, ['', 'I. PLAN DE TRABAJO']),
            $this->workbookRow(3, ['', 'UJC']),
            $this->workbookRow(4, ['1', 'Reunión del comité', '10-11, 23', '', '', '', '', '', '', '', '', '', '', '', '09:00', 'Salón']),
            $this->workbookRow(5, ['', 'Visita a MaryTierra', '', '12', '', '', '', '', '', '', '', '', '', '', '', 'MaryTierra']),
            $this->workbookRow(6, ['', 'Actividad mal fechada', '', '31 y 32', '', '', '', '', '', '', '', '', '', '', '', '']),
        ];

        app(StoreActivityCandidates::class)->store(
            $document,
            app(StructuredActivityParser::class)->parseSpreadsheet($rows, $document->anio),
        );

        $report = app(BuildImportReport::class)->build($document);

        $this->assertSame(5, $report['counts']['total']);
        $this->assertSame(1, $report['counts']['chapters']);
        $this->assertSame(1, $report['counts']['groups']);
        $this->assertSame(3, $report['counts']['activities']);
        $this->assertSame(1, $report['counts']['numbered_activities']);
        $this->assertSame(2, $report['counts']['unnumbered_activities']);
        $this->assertSame(3, $report['counts']['occurrences']);
        $this->assertGreaterThanOrEqual(1, $report['counts']['rows_with_warnings']);
        $this->assertNotEmpty($report['warnings']);
    }

    private function document(): DocumentoPlanificacion
    {
        $user = User::factory()->create();

        return DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan anual',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2027,
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);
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
