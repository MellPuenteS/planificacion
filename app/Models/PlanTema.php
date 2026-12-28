<?php

namespace App\Models;

use App\Models\Chumano\Cargo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanTema extends Model
{
    use HasFactory;

    protected $fillable = [
        'consejo_direccion_id',
        'acuerdo_origen_id',
        'titulo',
        'orden',
        'area_id',
        'cargo_id',
        'cargos_ids',
        'ponente_texto',
        'es_recurrente',
        'categoria',
    ];

    protected $casts = [
        'es_recurrente' => 'boolean',
        'cargos_ids' => 'array',
    ];

    public function consejoDireccion(): BelongsTo
    {
        return $this->belongsTo(ConsejoDireccion::class);
    }

    public function acuerdoOrigen(): BelongsTo
    {
        return $this->belongsTo(Acuerdo::class, 'acuerdo_origen_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'cargo_id');
    }

    /**
     * Devuelve todos los cargos del tema (cargos_ids o, en su defecto, cargo_id).
     */
    public function getCargosAttribute()
    {
        $ids = $this->cargos_ids ?? [];

        if (empty($ids) && $this->cargo_id) {
            $ids = [$this->cargo_id];
        }

        if (empty($ids)) {
            return collect();
        }

        return Cargo::whereIn('id', $ids)->get();
    }

    /**
     * Nombres de ponentes listos para mostrar/exportar.
     */
    public function getNombresPonentesAttribute(): array
    {
        $nombres = $this->cargos->pluck('name')->all();

        if (empty($nombres) && !empty($this->ponente_texto)) {
            $nombres = [$this->ponente_texto];
        }

        return $nombres;
    }
}