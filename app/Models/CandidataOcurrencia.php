<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidataOcurrencia extends Model
{
    protected $table = 'candidata_ocurrencias';

    protected $fillable = [
        'actividad_candidata_id',
        'mes',
        'dia_inicio',
        'dia_fin',
        'texto_original',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'mes' => 'integer',
            'dia_inicio' => 'integer',
            'dia_fin' => 'integer',
            'orden' => 'integer',
        ];
    }

    public function actividadCandidata(): BelongsTo
    {
        return $this->belongsTo(ActividadCandidata::class);
    }
}
