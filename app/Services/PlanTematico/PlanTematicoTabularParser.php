<?php

namespace App\Services\PlanTematico;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PlanTematicoTabularParser
{
    public function parse(string $ruta, string $extension): array
    {
        $extension = strtolower($extension);

        $filas = match ($extension) {
            'csv', 'txt' => $this->leerCsv($ruta),
            'xlsx', 'xls' => $this->leerExcel($ruta),
            default => throw new \InvalidArgumentException("Extensión no soportada: {$extension}"),
        };

        if (empty($filas)) {
            return [];
        }

        $encabezado = array_map(fn($h) => $this->normalizarEncabezado((string) $h), array_shift($filas));

        $resultado = [];
        foreach ($filas as $fila) {
            if ($this->filaVacia($fila)) {
                continue;
            }
            $resultado[] = $this->mapear($encabezado, $fila);
        }

        return $resultado;
    }

    private function leerCsv(string $ruta): array
    {
        $texto = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($ruta));

        $primeraLinea = strtok($texto, "\n") ?: '';
        $separador = ',';
        $max = -1;
        foreach ([',', ';', "\t"] as $c) {
            $n = substr_count($primeraLinea, $c);
            if ($n > $max) {
                $max = $n;
                $separador = $c;
            }
        }

        $filas = [];
        foreach (preg_split('/\R/', $texto) as $linea) {
            if (trim($linea) === '') {
                continue;
            }
            $filas[] = str_getcsv($linea, $separador);
        }

        return $filas;
    }

    /**
     * Lee la primera hoja de un XLSX o XLS usando PhpSpreadsheet.
     */
    private function leerExcel(string $ruta): array
    {
        $reader = IOFactory::createReaderForFile($ruta);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($ruta);
        $hoja = $spreadsheet->getActiveSheet();

        $filas = [];
        foreach ($hoja->getRowIterator() as $row) {
            $fila = [];
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            foreach ($cellIterator as $cell) {
                $valor = $cell->getValue();
                // Convertir fechas de Excel a string legible
                if ($valor instanceof \PhpOffice\PhpSpreadsheet\Shared\Date) {
                    $valor = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($valor)->format('Y-m-d');
                }
                $fila[] = $valor === null ? '' : (string) $valor;
            }
            $filas[] = $fila;
        }

        return $filas;
    }

    private function normalizarEncabezado(string $h): string
    {
        $h = mb_strtolower(trim($h), 'UTF-8');
        $h = str_replace(['á','é','í','ó','ú','ñ'], ['a','e','i','o','u','n'], $h);
        $h = preg_replace('/[^a-z0-9_]/', '_', $h);
        $h = preg_replace('/_+/', '_', $h);
        $h = trim($h, '_');

        return match ($h) {
            'fecha', 'date' => 'fecha',
            'no', 'no_', 'num', 'numero', 'n', 'punto', 'no_punto' => 'no_punto',
            'tema', 'asunto', 'titulo' => 'tema',
            'ponente', 'ponente_doc', 'ponente_original' => 'ponente_doc',
            'tipo', 'tipo_punto', 'categoria' => 'tipo_punto',
            'recurrente', 'es_recurrente' => 'es_recurrente',
            default => $h,
        };
    }

    private function mapear(array $encabezado, array $fila): array
    {
        $datos = [];
        foreach ($encabezado as $i => $col) {
            $datos[$col] = isset($fila[$i]) ? trim((string) $fila[$i]) : null;
        }

        $fecha = $this->normalizarFecha($datos['fecha'] ?? null);
        $noPunto = isset($datos['no_punto']) && $datos['no_punto'] !== '' ? (int) $datos['no_punto'] : null;
        $tipo = $datos['tipo_punto'] ?? null;
        if (! $tipo) {
            $tipo = ($noPunto !== null && $noPunto <= 4) ? 'Común' : 'Específico';
        }

        $recurrente = $this->parseBool($datos['es_recurrente'] ?? null);

        return [
            'fecha' => $fecha,
            'no_punto' => $noPunto,
            'tema' => $datos['tema'] ?? '',
            'ponente_doc' => $datos['ponente_doc'] ?? null,
            'tipo_punto' => $tipo,
            'es_recurrente' => $recurrente,
        ];
    }

    private function normalizarFecha(?string $valor): ?string
    {
        if (blank($valor)) {
            return null;
        }
        $valor = trim($valor);

        if (is_numeric($valor) && (float) $valor > 20000) {
            $fecha = Carbon::create(1900, 1, 1)->addDays((int) $valor - 2);
            return $fecha->format('Y-m-d');
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $formato) {
            try {
                return Carbon::createFromFormat($formato, $valor)->format('Y-m-d');
            } catch (\Throwable) {
                // siguiente
            }
        }

        try {
            return Carbon::parse($valor)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseBool(?string $valor): bool
    {
        if ($valor === null) {
            return false;
        }
        $v = mb_strtolower(trim($valor), 'UTF-8');
        return in_array($v, ['1', 'si', 'sí', 'true', 'yes', 'x'], true);
    }

    private function filaVacia(array $fila): bool
    {
        foreach ($fila as $valor) {
            if (trim((string) $valor) !== '') {
                return false;
            }
        }
        return true;
    }
}