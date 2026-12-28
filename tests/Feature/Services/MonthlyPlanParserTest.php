<?php

namespace Tests\Feature\Services;

use App\Services\MonthlyPlanParser;
use Tests\TestCase;

class MonthlyPlanParserTest extends TestCase
{
    public function test_it_parses_tasks_calendar_signatures_and_real_dates(): void
    {
        $blocks = [
            ['type' => 'paragraph', 'text' => 'Aprobado: Ana Pérez, Directora'],
            ['type' => 'paragraph', 'text' => 'PLAN DE TRABAJO INDIVIDUAL PARA EL MES DE enero DEL 2020'],
            ['type' => 'table', 'rows' => [
                [$this->cell('Tarea'), $this->cell('Lineamiento')],
                [$this->cell('Revisar correo'), $this->cell('Lineamiento 1')],
            ]],
            ['type' => 'table', 'rows' => [
                [$this->cell('Lunes 1'), $this->cell('Martes 2')],
                [
                    $this->cell("Revisar correo\n9:30-10:00 Revisar correo y nuevas indicaciones"),
                    $this->cell('-07:00 Revisar indicaciones'),
                ],
            ]],
            ['type' => 'paragraph', 'text' => 'Elaborado por: Luis Gómez'],
            ['type' => 'paragraph', 'text' => 'Especialista'],
        ];

        $parsed = app(MonthlyPlanParser::class)->parse($blocks, 2027, 6);

        $this->assertSame(1, $parsed['mes']);
        $this->assertSame(2020, $parsed['anio']);
        $this->assertSame('Ana Pérez', $parsed['aprobado_por']);
        $this->assertSame('Directora', $parsed['aprobado_por_cargo']);
        $this->assertSame('Luis Gómez', $parsed['elaborado_por']);
        $this->assertSame('Especialista', $parsed['elaborado_por_cargo']);
        $this->assertSame([['descripcion' => 'Revisar correo', 'lineamiento' => 'Lineamiento 1']], $parsed['tareas']);
        $this->assertCount(2, $parsed['dias']);
        $this->assertSame('2020-01-01', $parsed['dias'][0]['fecha']);
        $this->assertSame('Revisar correo', $parsed['dias'][0]['titular']);
        $this->assertSame('09:30', $parsed['dias'][0]['bloques'][0]['hora_inicio']);
        $this->assertSame('10:00', $parsed['dias'][0]['bloques'][0]['hora_fin']);
        $this->assertSame('07:00', $parsed['dias'][1]['bloques'][0]['hora_inicio']);
        $this->assertNotEmpty($parsed['warnings']);
    }

    public function test_it_assumes_pm_for_ambiguous_early_hours(): void
    {
        $blocks = [
            ['type' => 'paragraph', 'text' => 'PLAN DE TRABAJO INDIVIDUAL PARA EL MES DE marzo DEL 2020'],
            ['type' => 'table', 'rows' => [
                [$this->cell('Lunes 2')],
                [$this->cell('1:00-3:30 Revisar documentación')],
            ]],
        ];

        $parsed = app(MonthlyPlanParser::class)->parse($blocks, 2020);

        $this->assertSame('13:00', $parsed['dias'][0]['bloques'][0]['hora_inicio']);
        $this->assertSame('15:30', $parsed['dias'][0]['bloques'][0]['hora_fin']);
        $this->assertNotEmpty($parsed['warnings']);
    }

    /**
     * @return array{text: string, colspan: int}
     */
    private function cell(string $text, int $colspan = 1): array
    {
        return ['text' => $text, 'colspan' => $colspan];
    }
}
