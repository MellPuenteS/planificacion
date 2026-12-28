<?php

namespace App\Models\Chumano;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AreaAlias extends Model
{
    protected $table = 'area_aliases';

    protected $fillable = [
        'area_id',
        'alias',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }
}
