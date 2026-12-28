<?php

namespace App\Models\Chumano;

use App\AuditableTrait;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name'])]
#[Table('chumano_cargos')]
class Cargo extends Model
{
    use AuditableTrait, HasUlids;

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'chumano_area_cargo')
            ->using(AreaCargo::class)
            ->withPivot(['plazas', 'categoria_ocupacional', 'nivel_escolar', 'escala_salarial_id', 'admin'])
            ->withTimestamps();
    }
}
