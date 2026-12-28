<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanItem extends Model
{
    protected $table = 'plan_items';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_CUMPLIDA = 'cumplida';

    public const ESTADO_INCUMPLIDA = 'incumplida';

    public const ESTADO_SUSPENDIDA = 'suspendida';

    public const ESTADO_POSPUESTA = 'pospuesta';

    public const ESTADO_CANCELADA = 'cancelada';

    /**
     * @var array<string, string>
     */
    public const ESTADOS = [
        self::ESTADO_PENDIENTE => 'Pendiente',
        self::ESTADO_CUMPLIDA => 'Cumplida',
        self::ESTADO_INCUMPLIDA => 'Incumplida',
        self::ESTADO_SUSPENDIDA => 'Suspendida',
        self::ESTADO_POSPUESTA => 'Pospuesta',
        self::ESTADO_CANCELADA => 'Cancelada',
    ];

    protected $fillable = [
        'plan_mes_id',
        'numero',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'descripcion',
        'lugar',
        'dirige',
        'participantes',
        'observaciones',
        'es_titular',
        'es_nueva',
        'estado',
        'objetivo_id',
        'actividad_ocurrencia_id',
        'plan_rutina_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'es_titular' => 'boolean',
            'es_nueva' => 'boolean',
        ];
    }

    public function planMes(): BelongsTo
    {
        return $this->belongsTo(PlanMes::class);
    }

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(Objetivo::class);
    }

    public function ocurrencia(): BelongsTo
    {
        return $this->belongsTo(ActividadOcurrencia::class, 'actividad_ocurrencia_id');
    }

    public function rutina(): BelongsTo
    {
        return $this->belongsTo(PlanRutina::class, 'plan_rutina_id');
    }

    public function etiquetaEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? ucfirst((string) $this->estado);
    }
}
