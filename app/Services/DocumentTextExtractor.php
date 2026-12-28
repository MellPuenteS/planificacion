<?php

namespace App\Services;

use App\Models\DocumentoPlanificacion;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use ZipArchive;

class DocumentTextExtractor
{
    private const MAX_ARCHIVE_UNCOMPRESSED_BYTES = 52428800;

    public function extract(DocumentoPlanificacion $document): string
    {
        $contents = Storage::disk($document->disco)->get($document->archivo_path);

        $text = match (strtolower(pathinfo($document->archivo_path, PATHINFO_EXTENSION))) {
            'pdf' => $this->extractPdf($contents),
            'docx' => $this->extractDocx($contents),
            'xlsx' => $this->extractXlsx($contents),
            'csv' => $this->extractCsv($contents),
            default => throw new RuntimeException('El formato del documento no es compatible.'),
        };

        $text = trim($text);

        if ($text === '') {
            throw new RuntimeException('No se encontró texto extraíble en el documento.');
        }

        return $text;
    }

    /**
     * @return list<array{
     *     sheet: string,
     *     row_number: int,
     *     cells: list<string>,
     *     merged_range: string|null,
     *     merged_span: int,
     *     style: array{bold: bool, font_size: float|null, fill: string|null}|null
     * }>
     */
    public function extractSpreadsheetRows(DocumentoPlanificacion $document): array
    {
        if (strtolower(pathinfo($document->archivo_path, PATHINFO_EXTENSION)) !== 'xlsx') {
            throw new RuntimeException('La extracción por filas solo está disponible para archivos XLSX.');
        }

        return $this->readSpreadsheetRows(
            Storage::disk($document->disco)->get($document->archivo_path),
        );
    }

    /**
     * @return list<array{type: string, text?: string, rows?: list<list<array{text: string, colspan: int}>>}>
     */
    public function extractDocxBlocks(DocumentoPlanificacion $document): array
    {
        if (strtolower(pathinfo($document->archivo_path, PATHINFO_EXTENSION)) !== 'docx') {
            throw new RuntimeException('La extracción por bloques solo está disponible para archivos DOCX.');
        }

        return $this->readDocxBlocks(
            Storage::disk($document->disco)->get($document->archivo_path),
        );
    }

    /**
     * @return list<array{type: string, text?: string, rows?: list<list<array{text: string, colspan: int}>>}>
     */
    private function readDocxBlocks(string $contents): array
    {
        return $this->withArchive($contents, function (ZipArchive $archive): array {
            $document = $this->readXml($archive, 'word/document.xml');
            $xpath = new DOMXPath($document);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $body = $xpath->query('/w:document/w:body')->item(0);

            if ($body === null) {
                throw new RuntimeException('El DOCX no contiene un cuerpo de documento válido.');
            }

            $blocks = [];

            foreach ($body->childNodes as $child) {
                if (! $child instanceof DOMElement) {
                    continue;
                }

                if ($child->localName === 'p') {
                    $paragraph = $this->wordParagraphText($child, $xpath);

                    if ($paragraph !== '') {
                        $blocks[] = ['type' => 'paragraph', 'text' => $paragraph];
                    }

                    continue;
                }

                if ($child->localName === 'tbl') {
                    $rows = [];

                    foreach ($xpath->query('./w:tr', $child) as $row) {
                        $cells = [];

                        foreach ($xpath->query('./w:tc', $row) as $cell) {
                            $cells[] = [
                                'text' => $this->wordCellText($cell, $xpath),
                                'colspan' => $this->wordCellColspan($cell, $xpath),
                            ];
                        }

                        $rows[] = $cells;
                    }

                    $blocks[] = ['type' => 'table', 'rows' => $rows];
                }
            }

            return $blocks;
        });
    }

    private function wordCellText(DOMNode $cell, DOMXPath $xpath): string
    {
        $paragraphs = [];

        foreach ($xpath->query('./w:p', $cell) as $paragraph) {
            $text = $this->wordParagraphText($paragraph, $xpath);

            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }

        return implode("\n", $paragraphs);
    }

    private function wordCellColspan(DOMNode $cell, DOMXPath $xpath): int
    {
        $span = $xpath->query('./w:tcPr/w:gridSpan', $cell)->item(0);

        if (! $span instanceof DOMElement) {
            return 1;
        }

        $value = $span->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'val');

        return max(1, (int) ($value !== '' ? $value : $span->getAttribute('w:val')));
    }

    private function extractPdf(string $contents): string
    {
        $binary = (string) config('services.document_parser.pdftotext_binary', 'pdftotext');

        if ($binary === '') {
            throw new RuntimeException('Configure la ruta del ejecutable pdftotext para procesar documentos PDF.');
        }

        $process = new Process([$binary, '-layout', '-enc', 'UTF-8', '-', '-']);
        $process->setInput($contents);
        $process->setTimeout(60);

        try {
            $process->mustRun();
        } catch (ProcessFailedException|ProcessTimedOutException $exception) {
            throw new RuntimeException('No se pudo extraer el texto del PDF. Compruebe que sea un PDF válido y tenga texto seleccionable.', previous: $exception);
        }

        return $process->getOutput();
    }

    private function extractCsv(string $contents): string
    {
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new RuntimeException('No se pudo preparar el archivo CSV para su lectura.');
        }

        try {
            if (fwrite($stream, $contents) !== strlen($contents)) {
                throw new RuntimeException('No se pudo preparar el archivo CSV para su lectura.');
            }

            rewind($stream);
            $firstLine = fgets($stream);

            if (! is_string($firstLine)) {
                return '';
            }

            $delimiters = [',', ';', "\t"];
            $delimiter = $delimiters[0];
            $highestColumnCount = 0;

            foreach ($delimiters as $candidate) {
                $columnCount = count(str_getcsv($firstLine, $candidate, escape: ''));

                if ($columnCount > $highestColumnCount) {
                    $delimiter = $candidate;
                    $highestColumnCount = $columnCount;
                }
            }

            rewind($stream);
            $rows = [];

            while (($row = fgetcsv($stream, separator: $delimiter, escape: '')) !== false) {
                if (isset($row[0])) {
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]) ?? $row[0];
                }

                $rows[] = implode(' | ', array_map(
                    static fn (?string $value): string => trim((string) $value),
                    $row,
                ));
            }

            return implode("\n", $rows);
        } finally {
            fclose($stream);
        }
    }

    private function extractDocx(string $contents): string
    {
        return $this->withArchive($contents, function (ZipArchive $archive): string {
            $document = $this->readXml($archive, 'word/document.xml');
            $xpath = new DOMXPath($document);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $body = $xpath->query('/w:document/w:body')->item(0);

            if ($body === null) {
                throw new RuntimeException('El DOCX no contiene un cuerpo de documento válido.');
            }

            $lines = [];

            foreach ($body->childNodes as $child) {
                if (! $child instanceof DOMElement) {
                    continue;
                }

                if ($child->localName === 'p') {
                    $paragraph = $this->wordParagraphText($child, $xpath);

                    if ($paragraph !== '') {
                        $lines[] = $paragraph;
                    }

                    continue;
                }

                if ($child->localName === 'tbl') {
                    foreach ($xpath->query('./w:tr', $child) as $row) {
                        $cells = [];

                        foreach ($xpath->query('./w:tc', $row) as $cell) {
                            $cells[] = $this->wordParagraphText($cell, $xpath);
                        }

                        $line = trim(implode(' | ', $cells));

                        if ($line !== '') {
                            $lines[] = $line;
                        }
                    }
                }
            }

            return implode("\n", $lines);
        });
    }

    private function extractXlsx(string $contents): string
    {
        $rows = $this->readSpreadsheetRows($contents);

        return implode("\n", array_map(
            static fn (array $row): string => rtrim(implode(' | ', $row['cells']), ' |'),
            $rows,
        ));
    }

    /**
     * @return list<array{
     *     sheet: string,
     *     row_number: int,
     *     cells: list<string>,
     *     merged_range: string|null,
     *     merged_span: int,
     *     style: array{bold: bool, font_size: float|null, fill: string|null}|null
     * }>
     */
    private function readSpreadsheetRows(string $contents): array
    {
        return $this->withArchive($contents, function (ZipArchive $archive): array {
            $sharedStrings = $this->readSharedStrings($archive);
            $cellStyles = $this->readCellStyles($archive);
            $sheetNames = [];

            for ($index = 0; $index < $archive->numFiles; $index++) {
                $name = $archive->getNameIndex($index);

                if (is_string($name) && preg_match('/^xl\/worksheets\/sheet\d+\.xml$/', $name) === 1) {
                    $sheetNames[] = $name;
                }
            }

            sort($sheetNames, SORT_NATURAL);

            if ($sheetNames === []) {
                throw new RuntimeException('El XLSX no contiene hojas de cálculo que se puedan leer.');
            }

            $rows = [];

            foreach ($sheetNames as $sheetName) {
                $sheet = $this->readXml($archive, $sheetName);
                $xpath = new DOMXPath($sheet);
                $merges = $this->readMergeRanges($xpath);

                foreach ($xpath->query('//*[local-name()="row"]') as $row) {
                    if (! $row instanceof DOMElement) {
                        continue;
                    }

                    $rowNumber = (int) $row->getAttribute('r');
                    $cells = [];
                    $stylesByColumn = [];

                    foreach ($xpath->query('./*[local-name()="c"]', $row) as $cell) {
                        if (! $cell instanceof DOMElement) {
                            continue;
                        }

                        $reference = $cell->getAttribute('r');
                        $column = $this->columnIndex($reference);
                        $value = $this->spreadsheetCellText($cell, $xpath, $sharedStrings);
                        $styleIndex = $cell->getAttribute('s');

                        if ($styleIndex !== '') {
                            $stylesByColumn[$column] = $cellStyles[(int) $styleIndex] ?? null;
                        }

                        if ($value !== '') {
                            $cells[$column] = $value;
                        }
                    }

                    if ($cells === []) {
                        continue;
                    }

                    ksort($cells);
                    $values = [];
                    $rowStyle = null;

                    for ($column = 0; $column <= max(array_keys($cells)); $column++) {
                        $values[] = $cells[$column] ?? '';

                        if ($rowStyle === null && trim($cells[$column] ?? '') !== '') {
                            $rowStyle = $stylesByColumn[$column] ?? null;
                        }
                    }

                    if (implode('', $values) === '') {
                        continue;
                    }

                    $widestMerge = $this->widestMergeForRow($merges, $rowNumber);

                    $rows[] = [
                        'sheet' => $sheetName,
                        'row_number' => $rowNumber,
                        'cells' => $values,
                        'merged_range' => $widestMerge['ref'] ?? null,
                        'merged_span' => $widestMerge['span'] ?? 1,
                        'style' => $rowStyle,
                    ];
                }
            }

            return $rows;
        });
    }

    /**
     * @template TValue
     *
     * @param  callable(ZipArchive): TValue  $callback
     * @return TValue
     */
    private function withArchive(string $contents, callable $callback): mixed
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP ZIP es necesaria para leer documentos DOCX y XLSX.');
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'planificacion-');

        if ($temporaryPath === false) {
            throw new RuntimeException('No se pudo preparar el archivo para su lectura.');
        }

        try {
            if (file_put_contents($temporaryPath, $contents) !== strlen($contents)) {
                throw new RuntimeException('No se pudo preparar el archivo para su lectura.');
            }

            $archive = new ZipArchive;
            $opened = $archive->open($temporaryPath);

            if ($opened !== true) {
                throw new RuntimeException('El archivo DOCX/XLSX no es un contenedor válido.');
            }

            try {
                $this->assertArchiveSize($archive);

                return $callback($archive);
            } finally {
                $archive->close();
            }
        } finally {
            unlink($temporaryPath);
        }
    }

    private function assertArchiveSize(ZipArchive $archive): void
    {
        $totalSize = 0;

        for ($index = 0; $index < $archive->numFiles; $index++) {
            $statistics = $archive->statIndex($index);

            if ($statistics === false) {
                throw new RuntimeException('No se pudo verificar el contenido del archivo DOCX/XLSX.');
            }

            $totalSize += $statistics['size'];

            if ($totalSize > self::MAX_ARCHIVE_UNCOMPRESSED_BYTES) {
                throw new RuntimeException('El contenido descomprimido del DOCX/XLSX supera el límite permitido.');
            }
        }
    }

    private function readXml(ZipArchive $archive, string $path): DOMDocument
    {
        $contents = $archive->getFromName($path);

        if (! is_string($contents)) {
            throw new RuntimeException("No se encontró el componente requerido {$path} en el DOCX/XLSX.");
        }

        $document = new DOMDocument;
        $previousErrorMode = libxml_use_internal_errors(true);

        try {
            if (! $document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT)) {
                throw new RuntimeException("No se pudo leer el componente XML {$path} del DOCX/XLSX.");
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        return $document;
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(ZipArchive $archive): array
    {
        if ($archive->locateName('xl/sharedStrings.xml') === false) {
            return [];
        }

        $sharedStrings = $this->readXml($archive, 'xl/sharedStrings.xml');
        $xpath = new DOMXPath($sharedStrings);
        $values = [];

        foreach ($xpath->query('//*[local-name()="si"]') as $item) {
            $values[] = $item->textContent;
        }

        return $values;
    }

    /**
     * @return list<array{bold: bool, font_size: float|null, fill: string|null}>
     */
    private function readCellStyles(ZipArchive $archive): array
    {
        if ($archive->locateName('xl/styles.xml') === false) {
            return [];
        }

        $styles = $this->readXml($archive, 'xl/styles.xml');
        $xpath = new DOMXPath($styles);
        $fonts = [];

        foreach ($xpath->query('//*[local-name()="fonts"]/*[local-name()="font"]') as $font) {
            $sizeNode = $xpath->query('./*[local-name()="sz"]', $font)->item(0);
            $fonts[] = [
                'bold' => $xpath->query('./*[local-name()="b"]', $font)->length > 0,
                'font_size' => $sizeNode instanceof DOMElement ? (float) $sizeNode->getAttribute('val') : null,
            ];
        }

        $fills = [];

        foreach ($xpath->query('//*[local-name()="fills"]/*[local-name()="fill"]') as $fill) {
            $pattern = $xpath->query('./*[local-name()="patternFill"]', $fill)->item(0);
            $fills[] = $pattern instanceof DOMElement ? $this->fillColor($pattern, $xpath) : null;
        }

        $cellStyles = [];
        $index = 0;

        foreach ($xpath->query('//*[local-name()="cellXfs"]/*[local-name()="xf"]') as $xf) {
            $font = $fonts[(int) $xf->getAttribute('fontId')] ?? ['bold' => false, 'font_size' => null];
            $cellStyles[$index++] = [
                'bold' => $font['bold'],
                'font_size' => $font['font_size'],
                'fill' => $fills[(int) $xf->getAttribute('fillId')] ?? null,
            ];
        }

        return $cellStyles;
    }

    private function fillColor(DOMElement $pattern, DOMXPath $xpath): ?string
    {
        foreach (['fgColor', 'bgColor'] as $name) {
            $color = $xpath->query('./*[local-name()="'.$name.'"]', $pattern)->item(0);

            if (! $color instanceof DOMElement) {
                continue;
            }

            foreach (['rgb', 'theme', 'indexed'] as $attribute) {
                $value = $color->getAttribute($attribute);

                if ($value !== '') {
                    return $value;
                }
            }
        }

        $patternType = $pattern->getAttribute('patternType');

        return $patternType !== '' && $patternType !== 'none' ? $patternType : null;
    }

    /**
     * @return list<array{ref: string, min_col: int, max_col: int, min_row: int, max_row: int}>
     */
    private function readMergeRanges(DOMXPath $xpath): array
    {
        $ranges = [];

        foreach ($xpath->query('//*[local-name()="mergeCells"]/*[local-name()="mergeCell"]') as $merge) {
            $reference = strtoupper($merge->getAttribute('ref'));

            if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $reference, $matches) !== 1) {
                continue;
            }

            $ranges[] = [
                'ref' => $reference,
                'min_col' => $this->columnIndex($matches[1]),
                'max_col' => $this->columnIndex($matches[3]),
                'min_row' => (int) $matches[2],
                'max_row' => (int) $matches[4],
            ];
        }

        return $ranges;
    }

    /**
     * @param  list<array{ref: string, min_col: int, max_col: int, min_row: int, max_row: int}>  $merges
     * @return array{ref: string, span: int}|null
     */
    private function widestMergeForRow(array $merges, int $rowNumber): ?array
    {
        $widest = null;
        $widestSpan = 0;

        foreach ($merges as $merge) {
            if ($rowNumber < $merge['min_row'] || $rowNumber > $merge['max_row']) {
                continue;
            }

            $span = $merge['max_col'] - $merge['min_col'] + 1;

            if ($span > $widestSpan) {
                $widest = $merge;
                $widestSpan = $span;
            }
        }

        return $widest === null ? null : ['ref' => $widest['ref'], 'span' => $widestSpan];
    }

    private function spreadsheetCellText(DOMElement $cell, DOMXPath $xpath, array $sharedStrings): string
    {
        if ($cell->getAttribute('t') === 'inlineStr') {
            return trim($xpath->query('./*[local-name()="is"]', $cell)->item(0)?->textContent ?? '');
        }

        $value = $xpath->query('./*[local-name()="v"]', $cell)->item(0)?->textContent ?? '';

        if ($cell->getAttribute('t') === 's') {
            $index = filter_var($value, FILTER_VALIDATE_INT);

            return is_int($index) ? ($sharedStrings[$index] ?? '') : '';
        }

        return trim($value);
    }

    private function columnIndex(string $cellReference): int
    {
        if (preg_match('/^([A-Z]+)/i', $cellReference, $matches) !== 1) {
            throw new RuntimeException('El XLSX contiene una referencia de celda inválida.');
        }

        $column = 0;

        foreach (str_split(strtoupper($matches[1])) as $letter) {
            $column = ($column * 26) + ord($letter) - ord('A') + 1;
        }

        return $column - 1;
    }

    private function wordParagraphText(DOMNode $node, DOMXPath $xpath): string
    {
        $parts = [];

        foreach ($xpath->query('.//w:t | .//w:tab | .//w:br', $node) as $textNode) {
            $parts[] = match ($textNode->localName) {
                'tab', 'br' => ' ',
                default => $textNode->textContent,
            };
        }

        return trim(implode('', $parts));
    }
}
