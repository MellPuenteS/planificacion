<?php

namespace App\Models;

use App\Models\Chumano\Area;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantillaConsejoAcuerdo extends Model
{
    use HasFactory;

    protected $table = 'plantilla_consejo_acuerdos';

    protected $fillable = [
        'area_id',
        'descripcion',
        'responsable_cargo',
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

    public function scopeActivos($query)
    {
        return $query->where('activo', true)->orderBy('orden');
    }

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