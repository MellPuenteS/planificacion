<?php

namespace Tests\Feature\Services;

use App\Models\DocumentoPlanificacion;
use App\Services\DocumentTextExtractor;
use App\Services\MonthlyPlanParser;
use App\Services\StructuredActivityParser;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RealSampleFilesTest extends TestCase
{
    public function test_it_parses_the_real_excel_plan_with_tree_and_occurrences(): void
    {
        $document = $this->document('plan_de_trabajo_ver.xlsx', 'samples/plan.xlsx', 2025);
        $rows = app(DocumentTextExtractor::class)->extractSpreadsheetRows($document);
        $nodes = app(StructuredActivityParser::class)->parseSpreadsheet($rows, 2025);

        $this->assertCount(186, $rows);
        $this->assertCount(183, $nodes);

        $counts = array_count_values(array_column($nodes, 'category'));
        $this->assertSame(3, $counts['chapter']);
        $this->assertSame(38, $counts['group']);
        $this->assertSame(70, $counts['activity']);
        $this->assertSame(72, $counts['task']);

        $occurrences = array_sum(array_map(
            static fn (array $node): int => count($node['occurrences']),
            $nodes,
        ));
        $this->assertSame(959, $occurrences);

        $pleno = collect($nodes)->firstWhere('source_row', 5);

        $this->assertSame('activity', $pleno['category']);
        $this->assertSame('Pleno del   Central.', $pleno['activity']);
        $this->assertSame('Salón principal', $pleno['place']);
        $this->assertSame('directivo 1', $pleno['leader']);
        $this->assertSame('HSGTE', $pleno['participants']);
        $this->assertSame('10:00', $pleno['time_start']);
        $this->assertSame([
            ['month' => 6, 'day_start' => 10, 'day_end' => null, 'original_text' => '10', 'order' => 0],
            ['month' => 6, 'day_start' => 14, 'day_end' => null, 'original_text' => '14', 'order' => 1],
        ], $pleno['occurrences']);
        $this->assertStringContainsString('/grupo-hsgte', $pleno['route']);

        $heading = collect($nodes)->firstWhere('source_row', 4);

        $this->assertSame('group', $heading['category']);
        $this->assertSame('grupo', $heading['level']);
    }

    public function test_it_parses_the_real_word_monthly_plan_with_real_dates_and_24h_times(): void
    {
        $document = $this->document('pi_2020_para_pruebas.docx', 'samples/plan.docx', 2020);
        $parsed = app(MonthlyPlanParser::class)->parse(
            app(DocumentTextExtractor::class)->extractDocxBlocks($document),
            2020,
        );

        $this->assertSame(1, $parsed['mes']);
        $this->assertSame(2020, $parsed['anio']);
        $this->assertSame('Juaniquito Perez', $parsed['aprobado_por']);
        $this->assertSame('Direccion o Cargo', $parsed['aprobado_por_cargo']);

        $this->assertSame([
            ['descripcion' => 'Evaluar y controlar la seguridad informática de la empresa', 'lineamiento' => '8888'],
            ['descripcion' => 'Almacenar y revisar las trazas de los log de navegación y correo', 'lineamiento' => '688888'],
            ['descripcion' => 'Capacitar a los trabajadores sobre la seguridad informática', 'lineamiento' => '67855'],
        ], $parsed['tareas']);

        $this->assertCount(30, $parsed['dias']);

        $first = $parsed['dias'][0];
        $this->assertSame('2020-01-01', $first['fecha']);
        $this->assertSame('Revisar trazas de navegación y correo', $first['titular']);

        $dayNine = collect($parsed['dias'])->firstWhere('fecha', '2020-01-09');
        $lastBlock = end($dayNine['bloques']);
        $this->assertSame('13:00', $lastBlock['hora_inicio']);
        $this->assertSame('15:30', $lastBlock['hora_fin']);
        $this->assertSame('Escanear la red', $lastBlock['descripcion']);

        $dayTen = collect($parsed['dias'])->firstWhere('fecha', '2020-01-10');
        $this->assertSame('RRevisar de trazas bebidas de los trabajadores', $dayTen['titular']);

        $warnings = implode("\n", $parsed['warnings']);
        $this->assertStringContainsString('no coincide con la secuencia del calendario', $warnings);
        $this->assertStringContainsString('no corresponde al día indicado', $warnings);
    }

    private function document(string $fixture, string $path, int $year): DocumentoPlanificacion
    {
        Storage::fake('local');
        Storage::disk('local')->put($path, file_get_contents(base_path('tests/Fixtures/'.$fixture)));

        return new DocumentoPlanificacion([
            'disco' => 'local',
            'archivo_path' => $path,
            'anio' => $year,
        ]);
    }
}
