<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcuerdoChequeo extends Model
{
    use HasFactory;

    protected $table = 'acuerdo_chequeos';

    protected $fillable = [
        'acuerdo_id',
        'consejo_direccion_id',
        'fecha_chequeo',
        'resultado',
        'observaciones',
        'nueva_fecha_cumplimiento',
        'user_id',
    ];

    protected $casts = [
        'fecha_chequeo' => 'date',
        'nueva_fecha_cumplimiento' => 'date',
    ];

    // ── Relaciones ──────────────────────────────────────────────

    public function acuerdo(): BelongsTo
    {
        return $this->belongsTo(Acuerdo::class);
    }

    public function consejoDireccion(): BelongsTo
    {
        return $this->belongsTo(ConsejoDireccion::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}