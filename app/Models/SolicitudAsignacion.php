<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudAsignacion extends Model
{
    protected $table = 'solicitudes_asignacion';

    protected $fillable = [
        'actividad_origen_id',
        'asignador_id',
        'destinatario_id',
        'estado',
        'motivo_rechazo',
    ];

    public function actividadOrigen(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'actividad_origen_id');
    }

    public function asignador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignador_id');
    }

    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destinatario_id');
    }
}