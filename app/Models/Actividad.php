<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Actividad extends Model
{
    use HasFactory;

    protected $table = 'actividades';

    protected $fillable = [
        'plan_trabajo_id',
        'objetivo_id',
        'capitulo',
        'grupo',
        'subgrupo',
        'numero_fuente',
        'actividad_padre',
        'descripcion',
        'fecha_inicio',
        'fecha_fin',
        'periodo',
        'indicador',
        'recursos',
        'observaciones',
        'hora',
        'lugar',
        'dirige',
        'responsable_id',
        'responsable_text',
        'participantes',
        'estado',
        'distintivo',
        'tipo_modificacion',
        'parent_id',
        'estructura_nodo_id',
        'orden',
        'nivel',
        'ruta',
        'origen_actividad_id',
        'solo_lectura',
        'hora_inicio',
        'hora_fin',
        'datos_fuente',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'solo_lectura' => 'boolean',
            'orden' => 'integer',
            'datos_fuente' => 'array',
        ];
    }

    public function planTrabajo(): BelongsTo
    {
        return $this->belongsTo(PlanTrabajo::class);
    }

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(Objetivo::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function estructuraNodo(): BelongsTo
    {
        return $this->belongsTo(EstructuraPlanAnualNodo::class, 'estructura_nodo_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('orden')->orderBy('id');
    }

    public function origenActividad(): BelongsTo
    {
        return $this->belongsTo(self::class, 'origen_actividad_id');
    }

    public function copias(): HasMany
    {
        return $this->hasMany(self::class, 'origen_actividad_id');
    }

    public function ocurrencias(): HasMany
    {
        return $this->hasMany(ActividadOcurrencia::class)->orderBy('fecha_inicio')->orderBy('id');
    }

    public function horaFormateada(): ?string
    {
        if ($this->hora_inicio !== null) {
            $start = substr((string) $this->hora_inicio, 0, 5);
            $end = $this->hora_fin !== null
                ? ' – '.substr((string) $this->hora_fin, 0, 5)
                : '';

            return $start.$end;
        }

        $times = $this->ocurrencias
            ->map(function (ActividadOcurrencia $occurrence): ?string {
                if ($occurrence->hora_inicio === null) {
                    return null;
                }

                $start = substr((string) $occurrence->hora_inicio, 0, 5);
                $end = $occurrence->hora_fin !== null
                    ? ' – '.substr((string) $occurrence->hora_fin, 0, 5)
                    : '';

                return $start.$end;
            })
            ->filter()
            ->unique()
            ->values();

        if ($times->isEmpty()) {
            return null;
        }

        return $times->take(2)->implode(', ').($times->count() > 2 ? '…' : '');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->whereHas(
            'planTrabajo',
            fn (Builder $planQuery): Builder => $planQuery->visibleTo($user),
        );
    }
}
