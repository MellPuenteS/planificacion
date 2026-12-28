<?php

namespace App\Console\Commands;

use App\Models\DocumentoPlanificacion;
use App\Services\PurgeDocumentoPlanificacion;
use Illuminate\Console\Command;
use Throwable;

class PurgeExpiredEphemeralDocuments extends Command
{
    protected $signature = 'documentos:limpiar-efimeros';

    protected $description = 'Elimina las importaciones confidenciales abandonadas (archivo, candidatas y registro).';

    public function handle(PurgeDocumentoPlanificacion $purger): int
    {
        $documentos = DocumentoPlanificacion::query()
            ->efimeros()
            ->whereNotNull('expira_en')
            ->where('expira_en', '<=', now())
            ->get();

        $eliminados = 0;

        foreach ($documentos as $documento) {
            try {
                $purger->purge($documento);
                $eliminados++;
            } catch (Throwable $exception) {
                // El mensaje no incluye el nombre ni el contenido del documento.
                $this->warn("No se pudo limpiar la importación #{$documento->id}: {$exception->getMessage()}");
            }
        }

        $this->info("Importaciones efímeras eliminadas: {$eliminados} de {$documentos->count()}.");

        return self::SUCCESS;
    }
}
