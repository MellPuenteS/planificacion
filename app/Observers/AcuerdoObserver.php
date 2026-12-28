<?php

namespace App\Observers;

use App\Actions\SyncAgreementNotifications;
use App\Models\Acuerdo;

class AcuerdoObserver
{
    public function __construct(private SyncAgreementNotifications $syncAgreementNotifications) {}

    public function saved(Acuerdo $acuerdo): void
    {
        // Solo sincronizar si cambiaron campos relevantes
        if (! $acuerdo->wasRecentlyCreated &&
            ! $acuerdo->isDirty(['estado', 'fecha_cumplimiento', 'responsable_id', 'consejo_direccion_id', 'descripcion'])) {
            return;
        }

        $this->syncAgreementNotifications->handle($acuerdo);
    }
}