<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsejoDireccion extends Model
{
    use HasFactory;

    protected $table = 'consejos_direccion';

    protected $fillable = [
        'fecha_hora', 
        'lugar', 
        'estado',
        'tipo',
        'periodicidad',
        'frecuencia_meses',
        'involucrados',
        'frecuencia_personalizada',
        'area_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
        ];
    }

    public function acuerdos(): HasMany
    {
        return $this->hasMany(Acuerdo::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Chumano\Area::class, 'area_id');
    }

    // 🔑 RELACIÓN CORRECTA PARA LOS INVITADOS (Tabla Pivote)
    public function invitados()
    {
        return $this->belongsToMany(User::class, 'consejo_direccion_user', 'consejo_direccion_id', 'user_id');
    }

    public function planTemas(): HasMany
    {
        return $this->hasMany(PlanTema::class);
    }

    public function notificaciones(): HasMany
    {
        return $this->hasMany(Notificacion::class);
    }
    
    public function sesiones(): HasMany
    {
        return $this->hasMany(ConsejoSesion::class)->orderBy('fecha_hora');
    }

    public function puntosComunes(): array
    {
        return PlantillaConsejoPunto::query()
            ->activos()
            ->paraArea($this->area_id)
            ->get()
            ->toArray();
    }

    public function acuerdosPermanentes(): array
    {
        return PlantillaConsejoAcuerdo::query()
            ->activos()
            ->paraArea($this->area_id)
            ->get()
            ->toArray();
    }
    public function miembrosConsejo()
{
    return \App\Models\User::where('es_miembro_consejo', true)->get();
}
}