<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObjetivoIndicador extends Model
{
    protected $table = 'objetivo_indicadores';

    protected $fillable = [
        'objetivo_id',
        'orden',
        'indicador',
        'um',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(Objetivo::class);
    }
}
