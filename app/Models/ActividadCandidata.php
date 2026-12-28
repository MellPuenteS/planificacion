<?php

namespace App\Models;

use App\Models\Chumano\Area;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActividadCandidata extends Model
{
    protected $table = 'actividades_candidatas';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_APROBADA = 'aprobada';

    public const ESTADO_RECHAZADA = 'rechazada';

    public const ESTADO_EXCLUIDA = 'excluida';

    public const ESTADO_GENERADA = 'generada';

    /**
     * La actividad ya existía en el mismo grupo o subgrupo del plan destino:
     * no se incorporó y queda a la espera de que el usuario decida qué hacer.
     */
    public const ESTADO_REVISION = 'revision';

    protected $fillable = [
        'documento_planificacion_id',
        'objetivo',
        'actividad',
        'grupo',
        'subgrupo',
        'numero_fuente',
        'actividad_padre',
        'lugar_fuente',
        'responsable',
        'departamento',
        'categoria',
        'es_estrategica',
        'entidad_detectada',
        'seleccionada',
        'periodo',
        'fecha_inicio',
        'fecha_fin',
        'indicador',
        'recursos',
        'observaciones',
        'texto_fuente',
        'responsable_id',
        'area_id',
        'estado',
        'motivo_exclusion',
        'revision_nota',
        'revisado_por',
        'revisado_en',
        'contenido_hash',
        'actividad_generada_id',
        'parent_id',
        'nivel',
        'tipo',
        'ruta',
        'orden',
        'fila_fuente',
        'hora_inicio',
        'hora_fin',
        'dirige_texto',
        'participantes_texto',
        'coincide_filtro',
        'seleccion',
        'alertas_importacion',
        'datos_fuente',
    ];

    protected function casts(): array
    {
        return [
            'es_estrategica' => 'boolean',
            'entidad_detectada' => 'boolean',
            'seleccionada' => 'boolean',
            'coincide_filtro' => 'boolean',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'revisado_en' => 'datetime',
            'alertas_importacion' => 'array',
            'orden' => 'integer',
            'fila_fuente' => 'integer',
            'datos_fuente' => 'array',
        ];
    }

    public function documentoPlanificacion(): BelongsTo
    {
        return $this->belongsTo(DocumentoPlanificacion::class);
    }

    public function responsableAsignado(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function actividadGenerada(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'actividad_generada_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('orden')->orderBy('id');
    }

    public function ocurrencias(): HasMany
    {
        return $this->hasMany(CandidataOcurrencia::class, 'actividad_candidata_id')
            ->orderBy('mes')
            ->orderBy('orden')
            ->orderBy('id');
    }
}
