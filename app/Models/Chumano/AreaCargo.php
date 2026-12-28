<?php

namespace App\Models\Chumano;

use App\AuditableTrait;
use App\Enums\CategoriaOcupacionalEnum;
use App\Enums\NivelEscolarEnum;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class AreaCargo extends Pivot
{
    use AuditableTrait;

    public $incrementing = true;

    protected $table = 'chumano_area_cargo';

    protected $fillable = [
        'area_id',
        'cargo_id',
        'plazas',
        'categoria_ocupacional',
        'nivel_escolar',
        'escala_salarial_id',
        'admin',
    ];

    protected $casts = [
        'plazas' => 'integer',
        'categoria_ocupacional' => CategoriaOcupacionalEnum::class,
        'nivel_escolar' => NivelEscolarEnum::class,
        'admin' => 'boolean',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class);
    }

    public function escalaSalarial(): BelongsTo
    {
        return $this->belongsTo(EscalaSalarial::class, 'escala_salarial_id');
    }
}
