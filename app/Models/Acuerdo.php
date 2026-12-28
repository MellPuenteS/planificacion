<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Acuerdo extends Model
{
    use HasFactory;

    protected $fillable = [
        'consejo_direccion_id',
        'consejo_chequeo_id',
        'area_id',
        'descripcion',
        'responsable_id',
        'fecha_creacion',
        'fecha_cumplimiento',
        'fecha_cumplimiento_original',
        'estado',
        'tipo',
        'origen',
        'numero',
        'numero_anterior',
        'anio',
        'es_fijo',
        'veces_extendido',
        'veces_no_cumplido',
        'observaciones',
        'acuerdo_padre_id',
    ];

    protected $casts = [
        'fecha_creacion' => 'date',
        'fecha_cumplimiento' => 'date',
        'fecha_cumplimiento_original' => 'date',
        'anio' => 'integer',
        'numero' => 'integer',
        'numero_anterior' => 'integer',
        'es_fijo' => 'boolean',
        'veces_extendido' => 'integer',
        'veces_no_cumplido' => 'integer',
    ];

    // ── Relaciones ──────────────────────────────────────────────

    public function consejoDireccion(): BelongsTo
    {
        return $this->belongsTo(ConsejoDireccion::class);
    }

    public function consejoChequeo(): BelongsTo
    {
        return $this->belongsTo(ConsejoDireccion::class, 'consejo_chequeo_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function planTemaOrigen(): HasOne
    {
        return $this->hasOne(PlanTema::class, 'acuerdo_origen_id');
    }

    public function notificaciones(): HasMany
    {
        return $this->hasMany(Notificacion::class);
    }

    public function chequeos(): HasMany
    {
        return $this->hasMany(AcuerdoChequeo::class);
    }

    public function acuerdoPadre(): BelongsTo
    {
        return $this->belongsTo(Acuerdo::class, 'acuerdo_padre_id');
    }

    public function acuerdosHijos(): HasMany
    {
        return $this->hasMany(Acuerdo::class, 'acuerdo_padre_id');
    }

    // ── Scopes ──────────────────────────────────────────────────

    public function scopeDelAnio($query, int $anio)
    {
        return $query->where('anio', $anio);
    }

    public function scopePendientes($query)
    {
        return $query->whereIn('estado', ['pendiente', 'en_proceso', 'no_cumplido']);
    }

    public function scopeVencidos($query, $fecha = null)
    {
        $fecha = $fecha ?: now()->toDateString();
        return $query->where('fecha_cumplimiento', '<', $fecha)
                     ->whereIn('estado', ['pendiente', 'en_proceso', 'no_cumplido']);
    }

    public function scopePorVencer($query, $fecha, int $dias = 7)
    {
        $hasta = \Carbon\Carbon::parse($fecha)->addDays($dias)->toDateString();
        return $query->whereBetween('fecha_cumplimiento', [$fecha, $hasta])
                     ->whereIn('estado', ['pendiente', 'en_proceso', 'no_cumplido']);
    }

    public function scopeCumplidos($query)
    {
        return $query->where('estado', 'cumplido');
    }

    public function scopeFijos($query)
    {
        return $query->where('es_fijo', true);
    }

    // ── Helpers ─────────────────────────────────────────────────

    public static function siguienteNumero(int $anio): int
    {
        $numeros = static::where('anio', $anio)
            ->lockForUpdate()
            ->pluck('numero');

        return ($numeros->max() ?? 0) + 1;
    }

    public function estaVencido(): bool
    {
        return in_array($this->estado, ['pendiente', 'en_proceso', 'no_cumplido'])
            && $this->fecha_cumplimiento
            && $this->fecha_cumplimiento->isPast();
    }

    public function ultimoChequeo(): ?AcuerdoChequeo
    {
        return $this->chequeos()->latest('fecha_chequeo')->first();
    }
}