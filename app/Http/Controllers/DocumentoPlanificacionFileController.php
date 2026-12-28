<?php

namespace App\Http\Controllers;

use App\Models\DocumentoPlanificacion;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoPlanificacionFileController
{
    public function __invoke(DocumentoPlanificacion $documento): Response|StreamedResponse
    {
        $user = auth()->user();

        abort_unless(
            $user instanceof User
                && $user->hasRole('administrador')
                && $user->can('view_any_documento_planificacion'),
            403,
        );

        abort_unless($documento->archivoDisponible(), 404);

        $disk = Storage::disk($documento->disco);
        $nombre = basename($documento->archivo_path);

        if (method_exists($disk, 'path')) {
            $ruta = $disk->path($documento->archivo_path);

            if (is_file($ruta)) {
                return response()->file($ruta, [
                    'Content-Type' => $documento->mime_type,
                    'Content-Disposition' => 'inline; filename="'.addslashes($nombre).'"',
                ]);
            }
        }

        return response()->streamDownload(
            function () use ($disk, $documento): void {
                $stream = $disk->readStream($documento->archivo_path);

                if ($stream === null) {
                    return;
                }

                fpassthru($stream);
                fclose($stream);
            },
            $nombre,
            ['Content-Type' => $documento->mime_type],
        );
    }
}
