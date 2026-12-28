<?php

namespace App\Services;

use App\Models\DocumentoPlanificacion;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

class DocumentPreviewText
{
    /**
     * Máximo de líneas devueltas: el documento de CUPET supera las dos mil
     * filas y una vista con todo el texto sería inmanejable en el navegador.
     */
    public const MAX_LINEAS = 4000;

    /**
     * Texto del documento listo para previsualizar, una entrada por línea.
     *
     * @return array{
     *     disponible: bool,
     *     lineas: list<string>,
     *     total_lineas: int,
     *     recortado: bool,
     *     mensaje: string|null
     * }
     */
    public function previsualizar(DocumentoPlanificacion $document): array
    {
        $clave = $this->clave($document);

        $cacheado = Cache::get($clave);

        if (is_array($cacheado)) {
            return $cacheado;
        }

        if (! $document->archivoDisponible()) {
            return [
                'disponible' => false,
                'lineas' => [],
                'total_lineas' => 0,
                'recortado' => false,
                'mensaje' => 'El archivo original fue eliminado. Solo quedan las actividades que se alcanzaron a analizar.',
            ];
        }

        try {
            $texto = app(DocumentTextExtractor::class)->extract($document);
        } catch (Throwable $exception) {
            return [
                'disponible' => false,
                'lineas' => [],
                'total_lineas' => 0,
                'recortado' => false,
                'mensaje' => 'No se pudo leer el archivo: '.$exception->getMessage(),
            ];
        }

        $lineas = $this->lineas($texto);

        $resultado = [
            'disponible' => true,
            'lineas' => array_slice($lineas, 0, self::MAX_LINEAS),
            'total_lineas' => count($lineas),
            'recortado' => count($lineas) > self::MAX_LINEAS,
            'mensaje' => null,
        ];

        Cache::put($clave, $resultado, now()->addMinutes(10));

        return $resultado;
    }

    /**
     * Borra el texto completo que se hubiera cacheado para la previsualización.
     * Es imprescindible al destruir una importación confidencial: el cache
     * podría conservar el documento durante unos minutos más.
     */
    public function olvidar(DocumentoPlanificacion $document): void
    {
        Cache::forget($this->clave($document));
    }

    private function clave(DocumentoPlanificacion $document): string
    {
        return "documento-planificacion-preview-{$document->id}-{$document->updated_at?->timestamp}";
    }

    /**
     * @return list<string>
     */
    private function lineas(string $texto): array
    {
        $lineas = preg_split('/\R/u', $texto) ?: [];

        return array_values(array_map(
            static fn (string $linea): string => rtrim($linea),
            $lineas,
        ));
    }

    /**
     * Texto plano del documento, sin recortar. Se usa para el índice de
     * búsqueda y para calcular las coincidencias de una palabra.
     */
    public function textoCompleto(DocumentoPlanificacion $document): string
    {
        if (! $document->archivoDisponible()) {
            return '';
        }

        try {
            return app(DocumentTextExtractor::class)->extract($document);
        } catch (RuntimeException) {
            return '';
        }
    }
}
