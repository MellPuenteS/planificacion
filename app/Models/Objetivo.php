<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Objetivo extends Model
{
    use HasFactory;

    public const TIPO_OBJETIVO = 'objetivo';

    public const TIPO_TAREA = 'tarea';

    protected $fillable = [
        'plan_trabajo_id', 'plan_mes_id', 'tipo', 'orden', 'descripcion', 'lineamiento', 'indicador', 'um', 'meta', 'responsable_id',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function planTrabajo(): BelongsTo
    {
        return $this->belongsTo(PlanTrabajo::class);
    }

    public function planMes(): BelongsTo
    {
        return $this->belongsTo(PlanMes::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class);
    }

    /**
     * Un objetivo puede tener varios indicadores y cada uno lleva su propia
     * unidad de medida y meta.
     */
    public function indicadores(): HasMany
    {
        return $this->hasMany(ObjetivoIndicador::class)->orderBy('orden')->orderBy('id');
    }

    public function esTarea(): bool
    {
        return $this->tipo === self::TIPO_TAREA;
    }

    protected static function booted(): void
    {
        // Al convertir un objetivo en tarea se descartan sus indicadores:
        // las tareas solo conservan descripción y lineamiento.
        static::saved(function (Objetivo $objetivo): void {
            if ($objetivo->esTarea()) {
                $objetivo->indicadores()->delete();
            }
        });
    }
}
