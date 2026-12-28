<?php

namespace App\Jobs;

use App\Models\DocumentoPlanificacion;
use App\Services\BuildEstructuraPlanAnual;
use App\Services\DocumentTextExtractor;
use App\Services\StoreActivityCandidates;
use App\Services\StructuredActivityParser;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessPlanificacionDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 90];

    public function __construct(public int $documentId) {}

    public function handle(
        DocumentTextExtractor $textExtractor,
        StructuredActivityParser $activityParser,
        StoreActivityCandidates $candidateStore,
        BuildEstructuraPlanAnual $structureBuilder,
    ): void {
        $document = DocumentoPlanificacion::query()->findOrFail($this->documentId);

        if ($document->estado === DocumentoPlanificacion::ESTADO_REVISION) {
            return;
        }

        $document->update([
            'estado' => DocumentoPlanificacion::ESTADO_PROCESANDO,
            'error_message' => null,
        ]);

        $activities = strtolower(pathinfo($document->archivo_path, PATHINFO_EXTENSION)) === 'xlsx'
            ? $activityParser->parseSpreadsheet($textExtractor->extractSpreadsheetRows($document), $document->anio)
            : $activityParser->parse($textExtractor->extract($document), $document->anio);

        $stored = $candidateStore->store($document, $activities);

        // La estructura de capítulos, grupos y subgrupos se construye en el
        // mismo procesamiento. Así el Plan Anual RHD ya muestra la
        // estructura fija sin depender de ejecutar un comando manual.
        $structureBuilder->build($document);

        $attributes = [
            'estado' => DocumentoPlanificacion::ESTADO_REVISION,
            'procesado_en' => now(),
            'filas_leidas' => count($activities),
            'filas_guardadas' => $stored,
        ];

        // Política de confidencialidad: en una importación normal el archivo
        // original se elimina en cuanto termina el análisis. En una importación
        // efímera se conserva hasta que el usuario pulsa «Guardar», porque la
        // ventana de trabajo sigue mostrando el documento; el borrado total
        // (archivo, candidatas y registro) ocurre en PurgeDocumentoPlanificacion.
        if (! $document->esEfimero()
            && $document->eliminar_archivo_origen
            && $document->archivo_path !== ''
        ) {
            $disk = Storage::disk($document->disco);

            if ($disk->exists($document->archivo_path) && $disk->delete($document->archivo_path)) {
                $attributes['archivo_eliminado_en'] = now();
            }
        }

        $document->update($attributes);
    }

    public function failed(?Throwable $exception): void
    {
        DocumentoPlanificacion::query()
            ->whereKey($this->documentId)
            ->update([
                'estado' => DocumentoPlanificacion::ESTADO_ERROR,
                'error_message' => $exception?->getMessage() ?? 'No se pudo extraer ni organizar el contenido del documento.',
            ]);

        Log::error('Fallo al procesar un documento de planificación.', [
            'documento_planificacion_id' => $this->documentId,
            'exception' => $exception,
        ]);
    }
}
