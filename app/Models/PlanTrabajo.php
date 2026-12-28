<?php

namespace App\Models;

use App\Models\Chumano\AreaCargo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanTrabajo extends Model
{
    use HasFactory;

    protected $table = 'planes_trabajo';

    public const TIPO_GENERAL = 'general';

    public const TIPO_AREA = 'area';

    public const TIPO_INDIVIDUAL = 'individual';

    public const TIPO_MENSUAL = 'mensual';

    public const TIPO_ANUAL = 'anual';

    public const AMBITO_ENTIDAD = 'entidad';

    public const AMBITO_AREA = 'area';

    public const AMBITO_INDIVIDUAL = 'individual';

    protected $fillable = [
        'tipo',
        'ambito',
        'anio',
        'mes',
        'usuario_id',
        'area_id',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function objetivos(): HasMany
    {
        return $this->hasMany(Objetivo::class);
    }

    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class);
    }

    public function planMeses(): HasMany
    {
        return $this->hasMany(PlanMes::class)->orderBy('mes');
    }

    public function planRutinas(): HasMany
    {
        return $this->hasMany(PlanRutina::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasRole('administrador')) {
            return $query;
        }

        if ($user->hasRole('director') && $user->area_id !== null) {
            return $query->where(function ($q) use ($user) {
                // 1. Ve los planes de área de su área y subáreas
                $q->where(function ($sub) use ($user) {
                    $sub->where('tipo', self::TIPO_AREA)
                        ->whereIn('area_id', Area::idsWithDescendants((string) $user->area_id));
                })
                // 2. Y TAMBIÉN ve sus propios planes individuales (los que le asignaron)
                    ->orWhere(function ($sub) use ($user) {
                        $sub->where('tipo', self::TIPO_INDIVIDUAL)
                            ->where('usuario_id', $user->id);
                    });
            });
        }

        if ($user->hasRole('especialista')) {
            if ($user->area_id !== null && $user->cargo_id !== null && AreaCargo::query()
                ->where('area_id', $user->area_id)
                ->where('cargo_id', $user->cargo_id)
                ->where('admin', true)
                ->exists()) {
                return $query->where(function (Builder $query) use ($user): void {
                    $query->whereIn(
                        'area_id',
                        Area::idsWithDescendants((string) $user->area_id),
                    )->orWhere(function (Builder $query) use ($user): void {
                        $query
                            ->where('tipo', self::TIPO_INDIVIDUAL)
                            ->where('usuario_id', $user->getKey());
                    });
                });
            }

            return $query
                ->where('tipo', self::TIPO_INDIVIDUAL)
                ->whereIn('usuario_id', [$user->id, ...$user->subordinadoIds()]);
        }

        if ($user->hasRole('trabajador')) {
            return $query
                ->where('tipo', self::TIPO_INDIVIDUAL)
                ->where('usuario_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }
}
