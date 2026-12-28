<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ConsejoSesion extends Model
{
    protected $table = 'consejo_sesiones';

    protected $fillable = [
        'consejo_direccion_id',
        'fecha_hora',
        'lugar',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
        ];
    }

    public function consejoDireccion(): BelongsTo
    {
        return $this->belongsTo(ConsejoDireccion::class);
    }

    public function invitados(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'consejo_sesion_invitados')
            ->withTimestamps();
    }

    /**
     * Método de utilidad para obtener las áreas de los invitados.
     * Esto es CLAVE para filtrar la plantilla de temas.
     */
    public function getAreasInvitadasAttribute()
    {
        // Asumiendo que tu modelo User tiene una relación 'area'
        return $this->invitados->pluck('area_id')->filter()->unique();
    }
}