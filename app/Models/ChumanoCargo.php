<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChumanoCargo extends Model
{
    // 🔑 Le decimos a Laravel el nombre exacto de la tabla en tu ERP
    protected $table = 'chumano_cargos';

    protected $fillable = [
        'name',
    ];

    /**
     * 🔑 Relación con las áreas.
     * Esto permite filtrar los cargos según el área seleccionada.
     */
    public function areas()
    {
        // Ajusta los nombres de la tabla pivote y las llaves si es necesario.
        // Basado en tu captura, la tabla es 'chumano_area_cargo'.
        return $this->belongsToMany(
            ChumanoArea::class,       // El modelo de áreas
            'chumano_area_cargo',     // La tabla pivote
            'cargo_id',               // Llave foránea de este modelo (ChumanoCargo)
            'area_id'                 // Llave foránea del modelo relacionado (ChumanoArea)
        );
    }
}