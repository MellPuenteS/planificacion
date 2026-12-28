<?php

namespace Tests\Feature\Services;

use App\Models\DocumentoPlanificacion;
use App\Services\DocumentTextExtractor;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class DocumentTextExtractorTest extends TestCase
{
    public function test_it_extracts_text_from_a_searchable_pdf(): void
    {
        Storage::fake('local');
        $path = 'documentos-planificacion/fuente.pdf';
        Storage::disk('local')->put($path, $this->pdfWithText('Actividad: Mantenimiento de servidores'));

        $text = app(DocumentTextExtractor::class)->extract($this->document($path));

        $this->assertStringContainsString('Actividad: Mantenimiento de servidores', $text);
    }

    public function test_it_extracts_paragraphs_and_tables_from_a_docx(): void
    {
        Storage::fake('local');
        $path = 'documentos-planificacion/fuente.docx';
        Storage::disk('local')->put($path, $this->archive([
            'word/document.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
                .'<w:body><w:p><w:r><w:t>Objetivo estratégico</w:t></w:r></w:p>'
                .'<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Actividad</w:t></w:r></w:p></w:tc>'
                .'<w:tc><w:p><w:r><w:t>Responsable</w:t></w:r></w:p></w:tc></w:tr></w:tbl>'
                .'</w:body></w:document>',
        ]));

        $text = app(DocumentTextExtractor::class)->extract($this->document($path));

        $this->assertStringContainsString('Objetivo estratégico', $text);
        $this->assertStringContainsString('Actividad | Responsable', $text);
    }

    public function test_it_extracts_docx_blocks_with_tables_and_cell_paragraphs(): void
    {
        Storage::fake('local');
        $path = 'documentos-planificacion/plan-mensual.docx';
        Storage::disk('local')->put($path, $this->archive([
            'word/document.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
                .'<w:p><w:r><w:t>Aprobado: Ana Pérez</w:t></w:r></w:p>'
                .'<w:tbl><w:tr>'
                .'<w:tc><w:tcPr><w:gridSpan w:val="2"/></w:tcPr>'
                .'<w:p><w:r><w:t>Lunes 1</w:t></w:r></w:p><w:p><w:r><w:t>Revisar correo</w:t></w:r></w:p></w:tc>'
                .'<w:tc><w:p><w:r><w:t>Martes 2</w:t></w:r></w:p></w:tc>'
                .'</w:tr></w:tbl>'
                .'</w:body></w:document>',
        ]));

        $blocks = app(DocumentTextExtractor::class)->extractDocxBlocks($this->document($path));

        $this->assertSame('paragraph', $blocks[0]['type']);
        $this->assertSame('Aprobado: Ana Pérez', $blocks[0]['text']);
        $this->assertSame('table', $blocks[1]['type']);
        $this->assertSame(2, $blocks[1]['rows'][0][0]['colspan']);
        $this->assertSame("Lunes 1\nRevisar correo", $blocks[1]['rows'][0][0]['text']);
        $this->assertSame(1, $blocks[1]['rows'][0][1]['colspan']);
    }

    public function test_it_extracts_rows_from_xlsx_shared_strings(): void
    {
        Storage::fake('local');
        $path = 'documentos-planificacion/fuente.xlsx';
        Storage::disk('local')->put($path, $this->archive([
            'xl/sharedStrings.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<si><t>Actividad</t></si><si><t>Responsable</t></si>'
                .'<si><t>Mantenimiento preventivo</t></si><si><t>Informática</t></si></sst>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
                .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c></row>'
                .'<row r="2"><c r="A2" t="s"><v>2</v></c><c r="B2" t="s"><v>3</v></c></row>'
                .'</sheetData></worksheet>',
        ]));

        $text = app(DocumentTextExtractor::class)->extract($this->document($path));

        $this->assertSame("Actividad | Responsable\nMantenimiento preventivo | Informática", $text);
    }

    public function test_it_preserves_original_xlsx_column_positions_for_row_parsing(): void
    {
        Storage::fake('local');
        $path = 'documentos-planificacion/fuente.xlsx';
        Storage::disk('local')->put($path, $this->archive([
            'xl/sharedStrings.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<si><t>No.</t></si><si><t>Actividad</t></si><si><t>Lugar</t></si>'
                .'<si><t>2</t></si><si><t>Reunión del comité</t></si><si><t>MaryTierra</t></si></sst>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
                .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="P1" t="s"><v>2</v></c></row>'
                .'<row r="2"><c r="A2" t="s"><v>3</v></c><c r="B2" t="s"><v>4</v></c><c r="P2" t="s"><v>5</v></c></row>'
                .'</sheetData></worksheet>',
        ]));

        $rows = app(DocumentTextExtractor::class)->extractSpreadsheetRows($this->document($path));

        $this->assertSame(2, count($rows));
        $this->assertSame(2, $rows[1]['row_number']);
        $this->assertSame('2', $rows[1]['cells'][0]);
        $this->assertSame('Reunión del comité', $rows[1]['cells'][1]);
        $this->assertSame('MaryTierra', $rows[1]['cells'][15]);
    }

    public function test_it_reads_merged_ranges_and_cell_styles_from_xlsx(): void
    {
        Storage::fake('local');
        $path = 'documentos-planificacion/fuente.xlsx';
        Storage::disk('local')->put($path, $this->archive([
            'xl/sharedStrings.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<si><t>I. PLAN DE TRABAJO</t></si></sst>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<fonts count="2"><font><sz val="11"/></font><font><b/><sz val="16"/></font></fonts>'
                .'<fills count="2"><fill><patternFill patternType="none"/></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFCCCCCC"/></patternFill></fill></fills>'
                .'<cellXfs count="2"><xf fontId="0" fillId="0"/><xf fontId="1" fillId="1"/></cellXfs>'
                .'</styleSheet>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetData><row r="2"><c r="A2" t="s" s="1"><v>0</v></c></row></sheetData>'
                .'<mergeCells count="1"><mergeCell ref="A2:R2"/></mergeCells>'
                .'</worksheet>',
        ]));

        $rows = app(DocumentTextExtractor::class)->extractSpreadsheetRows($this->document($path));

        $this->assertSame('A2:R2', $rows[0]['merged_range']);
        $this->assertSame(18, $rows[0]['merged_span']);
        $this->assertTrue($rows[0]['style']['bold']);
        $this->assertSame(16.0, $rows[0]['style']['font_size']);
        $this->assertSame('FFCCCCCC', $rows[0]['style']['fill']);
    }

    public function test_it_reads_semicolon_delimited_csv_with_a_bom(): void
    {
        Storage::fake('local');
        $path = 'documentos-planificacion/fuente.csv';
        Storage::disk('local')->put($path, "\xEF\xBB\xBFActividad;Responsable\nMantenimiento;Informática\n");

        $text = app(DocumentTextExtractor::class)->extract($this->document($path));

        $this->assertSame("Actividad | Responsable\nMantenimiento | Informática", $text);
    }

    public function test_it_rejects_an_invalid_docx_archive(): void
    {
        Storage::fake('local');
        $path = 'documentos-planificacion/invalido.docx';
        Storage::disk('local')->put($path, 'not a zip archive');

        try {
            app(DocumentTextExtractor::class)->extract($this->document($path));
            $this->fail('Se esperaba que el archivo inválido fuera rechazado.');
        } catch (RuntimeException $exception) {
            $this->assertSame('El archivo DOCX/XLSX no es un contenedor válido.', $exception->getMessage());
        }
    }

    private function document(string $path): DocumentoPlanificacion
    {
        return new DocumentoPlanificacion([
            'disco' => 'local',
            'archivo_path' => $path,
        ]);
    }

    /**
     * @param  array<string, string>  $files
     */
    private function archive(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'document-test-');

        if ($path === false) {
            throw new RuntimeException('No se pudo crear el archivo de prueba.');
        }

        try {
            $archive = new ZipArchive;

            if ($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo DOCX/XLSX de prueba.');
            }

            foreach ($files as $filePath => $contents) {
                $archive->addFromString($filePath, $contents);
            }

            $archive->close();

            $contents = file_get_contents($path);

            if (! is_string($contents)) {
                throw new RuntimeException('No se pudo leer el archivo de prueba.');
            }

            return $contents;
        } finally {
            unlink($path);
        }
    }

    private function pdfWithText(string $text): string
    {
        $stream = 'BT /F1 12 Tf 72 720 Td ('.str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text).') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }
}
