<?php

namespace App\Models;

use App\Models\Chumano\Area;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantillaConsejoPunto extends Model
{
    use HasFactory;

    protected $table = 'plantilla_consejo_puntos';

    protected $fillable = [
        'area_id',
        'titulo',
        'ponente_cargo',
        'orden',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Scope para obtener solo los puntos activos, ordenados.
     */
    public function scopeActivos($query)
    {
        return $query->where('activo', true)->orderBy('orden');
    }

    /**
     * Scope para obtener los puntos de un área específica (o los globales si area_id es null).
     */
    public function scopeParaArea($query, ?string $areaId)
    {
        return $query->where(function ($q) use ($areaId) {
            $q->whereNull('area_id');
            if ($areaId) {
                $q->orWhere('area_id', $areaId);
            }
        });
    }
}

