<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChumanoArea extends Model
{
    protected $table = 'chumano_areas'; // Ajusta si se llama diferente
    
    public function cargos()
    {
        return $this->belongsToMany(ChumanoCargo::class, 'chumano_area_cargo', 'area_id', 'cargo_id');
    }
}