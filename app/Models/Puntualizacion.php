<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Puntualizacion extends Model
{
    protected $table = 'puntualizaciones';

    public const ESTADO_BORRADOR = 'borrador';

    public const ESTADO_CERRADA = 'cerrada';

    /**
     * Modificaciones admitidas en la columna (7) del modelo de puntualización.
     *
     * @var array<string, string>
     */
    public const MODIFICACIONES = [
        'M' => 'Modificada (M)',
        'P' => 'Pospuesta (P)',
        'E' => 'Eliminada (E)',
        'NT' => 'Nueva tarea (NT)',
    ];

    protected $fillable = [
        'plan_trabajo_id',
        'area_id',
        'anio',
        'mes',
        'estado',
        'elaborado_por',
        'elaborado_por_cargo',
        'aprobado_por',
        'aprobado_por_cargo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'mes' => 'integer',
        ];
    }

    public function planTrabajo(): BelongsTo
    {
        return $this->belongsTo(PlanTrabajo::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PuntualizacionItem::class)->orderBy('orden')->orderBy('id');
    }

    public function etiquetaPeriodo(): string
    {
        return PlanMes::nombreMes($this->mes).' de '.$this->anio;
    }

    /**
     * @return array{total: int, modificadas: int, pospuestas: int, eliminadas: int, nuevas: int}
     */
    public function resumenModificaciones(): array
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return [
            'total' => $items->count(),
            'modificadas' => $items->where('modificacion', 'M')->count(),
            'pospuestas' => $items->where('modificacion', 'P')->count(),
            'eliminadas' => $items->where('modificacion', 'E')->count(),
            'nuevas' => $items->where('modificacion', 'NT')->count(),
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('administrador')) {
            return $query;
        }

        if ($user->hasRole('director')) {
            $areaIds = $user->area_id !== null
                ? Area::idsWithDescendants((string) $user->area_id)
                : [];

            return $query->where(function (Builder $query) use ($user, $areaIds): void {
                $query
                    ->whereIn('area_id', $areaIds)
                    ->orWhereHas('planTrabajo', fn (Builder $planQuery): Builder => $planQuery
                        ->where('usuario_id', $user->id));
            });
        }

        return $query->whereRaw('1 = 0');
    }
}
