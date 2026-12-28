<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PuntualizacionItem extends Model
{
    protected $table = 'puntualizacion_items';

    protected $fillable = [
        'puntualizacion_id',
        'actividad_id',
        'numero',
        'capitulo',
        'descripcion',
        'fecha_planificada',
        'hora_planificada',
        'lugar_planificado',
        'modificacion',
        'fecha_puntualizada',
        'hora_puntualizada',
        'lugar_puntualizado',
        'dirigente',
        'participantes',
        'observaciones',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'fecha_planificada' => 'date',
            'fecha_puntualizada' => 'date',
            'orden' => 'integer',
        ];
    }

    public function puntualizacion(): BelongsTo
    {
        return $this->belongsTo(Puntualizacion::class);
    }

    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class);
    }

    public function etiquetaModificacion(): string
    {
        return Puntualizacion::MODIFICACIONES[$this->modificacion] ?? 'Sin cambios';
    }

    /**
     * Fecha que finalmente rige la tarea: la puntualizada cuando existe y,
     * en su defecto, la planificada en el PAA.
     */
    public function fechaVigente(): ?string
    {
        return ($this->fecha_puntualizada ?? $this->fecha_planificada)?->toDateString();
    }
}
