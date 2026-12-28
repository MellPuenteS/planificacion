<?php

namespace App\Services;

use App\Models\DocumentoPlanificacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Destruye una importación confidencial sin dejar rastro: archivo original,
 * candidatas de revisión, ocurrencias y registro del documento. El plan que
 * ya se haya generado con las actividades elegidas se conserva.
 */
class PurgeDocumentoPlanificacion
{
    public function purge(DocumentoPlanificacion $document): void
    {
        $this->eliminarArchivo($document);

        app(DocumentPreviewText::class)->olvidar($document);

        DB::transaction(function () use ($document): void {
            // El borrado de las candidatas arrastra en cascada sus
            // ocurrencias. Se hace explícito para no depender del orden.
            $document->actividadesCandidatas()->delete();
            $document->delete();
        });
    }

    private function eliminarArchivo(DocumentoPlanificacion $document): void
    {
        if ($document->archivo_path === '') {
            return;
        }

        try {
            $disk = Storage::disk($document->disco);

            if ($disk->exists($document->archivo_path) && ! $disk->delete($document->archivo_path)) {
                throw new RuntimeException('No se pudo eliminar el archivo confidencial del almacenamiento privado.');
            }
        } catch (RuntimeException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            // Nunca se registra el contenido ni el nombre del documento.
            Log::error('No se pudo eliminar el archivo de una importación efímera.', [
                'documento_planificacion_id' => $document->id,
                'exception' => $exception,
            ]);

            throw new RuntimeException('No se pudo eliminar el archivo confidencial del almacenamiento privado.', previous: $exception);
        }
    }
}
