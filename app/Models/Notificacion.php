<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notificacion extends Model
{
    use HasFactory;

    // Tipos de alerta
    public const TIPO_ACUERDO_REGISTRADO   = 'acuerdo_registrado';
    public const TIPO_RECORDATORIO_7_DIAS  = 'recordatorio_7_dias';
    public const TIPO_RECORDATORIO_3_DIAS  = 'recordatorio_3_dias';
    public const TIPO_RECORDATORIO_1_DIA   = 'recordatorio_1_dia';
    public const TIPO_RECORDATORIO_2_HORAS = 'recordatorio_2_horas';

    // Estados
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_ENVIADO   = 'enviado';
    public const ESTADO_LEIDO     = 'leido';

    protected $table = 'notificaciones';

    protected $fillable = [
        'consejo_direccion_id',
        'acuerdo_id',
        'usuario_id',
        'tipo_alerta',
        'fecha_envio',
        'canal',
        'estado',
        'mensaje',
    ];

    protected function casts(): array
    {
        return [
            'fecha_envio' => 'datetime',
        ];
    }

    // -----------------------------------------------------------------
    // Relaciones
    // -----------------------------------------------------------------

    public function consejoDireccion(): BelongsTo
    {
        return $this->belongsTo(ConsejoDireccion::class);
    }

    public function acuerdo(): BelongsTo
    {
        return $this->belongsTo(Acuerdo::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    // -----------------------------------------------------------------
    // Scopes
    // -----------------------------------------------------------------

    /**
     * Notificaciones visibles para el usuario dado.
     *
     * Reglas:
     *  - Administrador: ve todas.
     *  - Resto de usuarios: solo las suyas, ya programadas, y:
     *      · si tienen acuerdo  → el acuerdo debe pertenecer a su área;
     *      · si NO tienen acuerdo (solo consejo) → el consejo debe ser de su área.
     *
     * Nota: `fecha_envio` es NOT NULL en el esquema, por lo que no hace falta
     *       el `orWhereNull` que sí tendríamos si fuera nullable.
     */
    public function scopeVisiblePara(Builder $query, User $user): Builder
    {
        if ($user->hasRole('administrador')) {
            return $query;
        }

        return $query
            ->where('usuario_id', $user->getKey())
            ->where('fecha_envio', '<=', now())
            ->where(function (Builder $q) use ($user): void {
                // Con acuerdo → el acuerdo debe ser de su área.
                $q->whereHas('acuerdo', fn (Builder $a) => $a->where('area_id', $user->area_id))
                  // Sin acuerdo → el consejo debe ser de su área.
                  ->orWhere(function (Builder $q2) use ($user): void {
                      $q2->whereNull('acuerdo_id')
                         ->whereHas('consejoDireccion', fn ($c) => $c->where('area_id', $user->area_id));
                  });
            });
    }

    /**
     * Notificaciones aún no leídas para el usuario.
     * Útil para la campanita o contadores.
     */
    public function scopeNoLeidas(Builder $query): Builder
    {
        return $query->where('estado', '!=', self::ESTADO_LEIDO);
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    public function estaLeida(): bool
    {
        return $this->estado === self::ESTADO_LEIDO;
    }

    public function marcarComoLeida(): bool
    {
        if ($this->estaLeida()) {
            return false;
        }

        return $this->update(['estado' => self::ESTADO_LEIDO]);
    }
}