<?php

namespace App\Filament\Resources\DocumentoPlanificacions\Pages;

use App\Filament\Resources\DocumentoPlanificacions\DocumentoPlanificacionResource;
use App\Filament\Resources\DocumentoPlanificacions\Schemas\DocumentoPlanificacionForm;
use App\Jobs\ProcessPlanificacionDocument as ProcessPlanificacionDocumentJob;
use App\Models\DocumentoPlanificacion;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CreateDocumentoPlanificacion extends CreateRecord
{
    protected static string $resource = DocumentoPlanificacionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = auth()->user();
        $path = $data['archivo_path'] ?? null;

        abort_unless($actor instanceof User && is_string($path), 422);

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            throw new RuntimeException('No se pudo encontrar el archivo cargado en el almacenamiento privado.');
        }

        $data['subido_por'] = $actor->id;
        $data['disco'] = 'local';
        $mimeType = $disk->mimeType($path);
        $fileSize = $disk->size($path);

        if (! is_string($mimeType) || ! is_int($fileSize)) {
            throw new RuntimeException('No se pudieron leer los metadatos del archivo cargado.');
        }

        $data['mime_type'] = $mimeType;
        $data['file_size'] = $fileSize;
        $data['estado'] = DocumentoPlanificacion::ESTADO_CARGADO;

        // En la importación efímera el archivo nunca se borra durante el
        // análisis: debe seguir disponible para trabajar en la ventana y se
        // destruye completo al pulsar guardar (o al caducar).
        if ($data['efimero'] ?? false) {
            $data['eliminar_archivo_origen'] = false;
            $data['expira_en'] = now()->addMinutes(DocumentoPlanificacionForm::MINUTOS_VIGENCIA_EFIMERA);
        }

        return $data;
    }

    /**
     * Al terminar la carga, las importaciones confidenciales abren la ventana
     * de trabajo directamente. El redireccionamiento clásico de Filament
     * intentaría ir al listado, donde el documento efímero no aparece.
     */
    protected function getRedirectUrl(): string
    {
        $record = $this->getRecord();

        if ($record->esEfimero() && static::canAccess(['record' => $record])) {
            return static::getResource()::getUrl('view', ['record' => $record]);
        }

        return static::getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        if (app()->isLocal()) {
            ProcessPlanificacionDocumentJob::dispatchSync($this->record->id);

            return;
        }

        ProcessPlanificacionDocumentJob::dispatch($this->record->id)->afterCommit();
    }
}
