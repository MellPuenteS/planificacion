<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class DocumentoPlanificacion extends Model
{
    protected $table = 'documentos_planificacion';

    public const ESTADO_CARGADO = 'cargado';

    public const ESTADO_PROCESANDO = 'procesando';

    public const ESTADO_REVISION = 'revision';

    public const ESTADO_ERROR = 'error';

    /**
     * Margen (en minutos) que cubre los reintentos del job (timeout 180 s x 3
     * intentos más sus backoffs). Pasado ese margen, un documento en
     * "procesando" se considera atascado: el proceso murió sin pasar por
     * failed() y debe poder reprocesarse desde la interfaz.
     */
    public const MINUTOS_MAXIMOS_PROCESANDO = 15;

    protected $fillable = [
        'subido_por',
        'nombre',
        'archivo_path',
        'disco',
        'mime_type',
        'file_size',
        'anio',
        'palabra_filtro',
        'columna_filtro',
        'area_filter_ids',
        'solo_estrategicas',
        'excluir_duplicadas',
        'guardar_solo_coincidencias',
        'eliminar_archivo_origen',
        'efimero',
        'expira_en',
        'archivo_eliminado_en',
        'filas_leidas',
        'filas_guardadas',
        'estado',
        'error_message',
        'procesado_en',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'area_filter_ids' => 'array',
            'solo_estrategicas' => 'boolean',
            'excluir_duplicadas' => 'boolean',
            'guardar_solo_coincidencias' => 'boolean',
            'eliminar_archivo_origen' => 'boolean',
            'efimero' => 'boolean',
            'expira_en' => 'datetime',
            'archivo_eliminado_en' => 'datetime',
            'filas_leidas' => 'integer',
            'filas_guardadas' => 'integer',
            'file_size' => 'integer',
            'procesado_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subido_por');
    }

    public function actividadesCandidatas(): HasMany
    {
        return $this->hasMany(ActividadCandidata::class);
    }

    /**
     * Importaciones de trabajo: viven ocultas en el listado y se destruyen
     * por completo al guardar el plan o al caducar.
     */
    public function scopeNoEfimeros(Builder $query): Builder
    {
        return $query->where('efimero', false);
    }

    public function scopeEfimeros(Builder $query): Builder
    {
        return $query->where('efimero', true);
    }

    public function esEfimero(): bool
    {
        return (bool) $this->efimero;
    }

    public function isStuck(): bool
    {
        return $this->estado === self::ESTADO_PROCESANDO
            && $this->updated_at !== null
            && $this->updated_at->copy()
                ->addMinutes(self::MINUTOS_MAXIMOS_PROCESANDO)
                ->isPast();
    }

    /**
     * El archivo original puede haberse eliminado a propósito por la política
     * de confidencialidad. Sin archivo no se puede reprocesar.
     */
    public function archivoDisponible(): bool
    {
        if ($this->archivo_eliminado_en !== null || $this->archivo_path === '') {
            return false;
        }

        return Storage::disk($this->disco)->exists($this->archivo_path);
    }
}
