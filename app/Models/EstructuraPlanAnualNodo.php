<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EstructuraPlanAnualNodo extends Model
{
    protected $table = 'estructura_plan_anual_nodos';

    public const NIVEL_CAPITULO = 'capitulo';

    public const NIVEL_GRUPO = 'grupo';

    public const NIVEL_SUBGRUPO = 'subgrupo';

    protected $fillable = [
        'parent_id',
        'plan_trabajo_id',
        'nivel',
        'nombre',
        'clave',
        'ocurrencia',
        'orden',
        'ruta',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'ocurrencia' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('orden')
            ->orderBy('id');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeAvailableForPlan(Builder $query, PlanTrabajo $plan): Builder
    {
        return $query->where(function (Builder $query) use ($plan): void {
            $query->whereNull('plan_trabajo_id')
                ->orWhere('plan_trabajo_id', $plan->id);
        });
    }

    public function esContenedor(): bool
    {
        return in_array($this->nivel, [
            self::NIVEL_CAPITULO,
            self::NIVEL_GRUPO,
            self::NIVEL_SUBGRUPO,
        ], true);
    }
}
