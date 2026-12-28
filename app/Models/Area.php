<?php

namespace App\Models;

use App\Models\Chumano\Area as ChumanoArea;
use Illuminate\Database\Eloquent\Attributes\Table;

#[Table('chumano_areas')]
class Area extends ChumanoArea
{
    // Alias para el AreaResource de Filament, que busca App\Models\Area.
}
