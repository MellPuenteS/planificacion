<?php

namespace App\Services\PlanTematico;

class PlanTematicoParser
{
    public function parse(string $textoConvertido): array
    {
        $filas = [];

        // Normalizar saltos de línea
        $texto = str_replace(["\r\n", "\r"], "\n", $textoConvertido);

        // Convertir a líneas y limpiar
        $lineas = array_map('trim', explode("\n", $texto));
        $lineas = array_values(array_filter($lineas, fn($l) => $l !== ''));

        $fechaActual = null;
        $temaPendiente = null;
        $numeroPendiente = null;
        $esperandoPonente = false;

        foreach ($lineas as $linea) {
            // 1. Detectar fecha (ej. "7 de enero", "14 de enero")
            if (preg_match('/^(\d{1,2})\s+de\s+(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)\s*(?:2026)?$/iu', $linea, $m)) {
                $fechaActual = $this->parseFecha($m[1], $m[2]);
                $temaPendiente = null;
                $numeroPendiente = null;
                $esperandoPonente = false;
                continue;
            }

            // 2. Detectar número de tema (línea que es solo un número)
            if (preg_match('/^(\d{1,2})$/', $linea, $m)) {
                $numeroPendiente = (int) $m[1];
                $esperandoPonente = false;
                continue;
            }

            // 3. Si hay número pendiente y no hay tema, esta línea es el tema
            if ($numeroPendiente !== null && $temaPendiente === null) {
                $lineaLower = mb_strtolower($linea, 'UTF-8');
                if (
                    str_contains($lineaLower, 'puntos a desarrollar') ||
                    $lineaLower === 'tema' ||
                    $lineaLower === 'ponente' ||
                    $lineaLower === 'no' ||
                    $lineaLower === 'no.' ||
                    str_starts_with($lineaLower, 'consejos de')
                ) {
                    $numeroPendiente = null;
                    continue;
                }

                $temaPendiente = $linea;
                $esperandoPonente = true;
                continue;
            }

            // 4. Si esperamos ponente y hay tema, esta línea es el ponente
            if ($esperandoPonente && $temaPendiente !== null && $numeroPendiente !== null) {
                $ponente = $linea;

                $filas[] = [
                    'fecha' => $fechaActual,
                    'no_punto' => $numeroPendiente,
                    'tema' => $temaPendiente,
                    'ponente_doc' => $ponente,
                    'tipo_punto' => $numeroPendiente <= 4 ? 'Común' : 'Específico',
                ];

                $temaPendiente = null;
                $numeroPendiente = null;
                $esperandoPonente = false;
            }
        }

        return $filas;
    }

    private function parseFecha(string $dia, string $mesNombre): string
    {
        $meses = [
            'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4,
            'mayo' => 5, 'junio' => 6, 'julio' => 7, 'agosto' => 8,
            'septiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12,
        ];
        $mes = $meses[mb_strtolower($mesNombre, 'UTF-8')] ?? 1;
        return sprintf('2026-%02d-%02d', $mes, (int) $dia);
    }
}