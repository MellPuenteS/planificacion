<?php

namespace App\Services;

use App\Models\Acuerdo;
use App\Models\AcuerdoChequeo;
use App\Models\ConsejoDireccion;
use App\Models\PlantillaConsejoAcuerdo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AcuerdoService
{
    private int $ventanaChequeoDias;

    public function __construct()
    {
        $this->ventanaChequeoDias = (int) config('planificacion.ventana_chequeo_dias', 7);
    }

    /**
     * Crea un acuerdo con número, año y consejo de chequeo automáticos.
     */
    public function crear(array $data): Acuerdo
    {
        return DB::transaction(function () use ($data) {
            $anio = isset($data['fecha_creacion'])
                ? Carbon::parse($data['fecha_creacion'])->year
                : now()->year;

            $data['anio'] = $anio;
            $data['numero'] = Acuerdo::siguienteNumero($anio);
            $data['fecha_creacion'] = $data['fecha_creacion'] ?? now()->toDateString();
            $data['origen'] = $data['origen'] ?? 'consejo';
            $data['estado'] = $data['estado'] ?? 'pendiente';

            $acuerdo = Acuerdo::create($data);

            $this->asignarConsejoDeChequeo($acuerdo);

            return $acuerdo;
        });
    }

    /**
     * Registra un chequeo y actualiza estado, contadores y consejo de chequeo.
     * Resultados válidos: cumplido, en_proceso, extendido, no_cumplido.
     */
    public function chequear(Acuerdo $acuerdo, array $data, ?ConsejoDireccion $consejo = null): AcuerdoChequeo
    {
        return DB::transaction(function () use ($acuerdo, $data, $consejo) {
            $resultado = $data['resultado'] ?? null;

            if (! in_array($resultado, ['cumplido', 'en_proceso', 'extendido', 'no_cumplido'])) {
                throw new \InvalidArgumentException('Resultado de chequeo no válido.');
            }

            if (in_array($resultado, ['en_proceso', 'extendido'])) {
                $nuevaFecha = $data['nueva_fecha_cumplimiento'] ?? null;
                if (blank($nuevaFecha)) {
                    throw new \InvalidArgumentException('Debe indicar una nueva fecha de cumplimiento futura para este resultado.');
                }
                if (Carbon::parse($nuevaFecha)->lt(now()->startOfDay())) {
                    throw new \InvalidArgumentException('La fecha de cumplimiento no puede ser anterior a la fecha actual.');
                }
            }

            if ($resultado === 'no_cumplido') {
                $accion = $data['accion_no_cumplido'] ?? null;
                if (! in_array($accion, ['reprogramar', 'trasladar_siguiente_anio'])) {
                    throw new \InvalidArgumentException('Debe indicar qué hacer con el acuerdo no cumplido: reprogramar o trasladar al siguiente año.');
                }
                if ($accion === 'reprogramar') {
                    $nuevaFecha = $data['nueva_fecha_cumplimiento'] ?? null;
                    if (blank($nuevaFecha)) {
                        throw new \InvalidArgumentException('Debe indicar nueva fecha de cumplimiento al reprogramar.');
                    }
                    if (Carbon::parse($nuevaFecha)->lt(now()->startOfDay())) {
                        throw new \InvalidArgumentException('La nueva fecha de cumplimiento no puede ser anterior a la fecha actual.');
                    }
                }
            }

            $chequeo = AcuerdoChequeo::create([
                'acuerdo_id' => $acuerdo->id,
                'consejo_direccion_id' => $consejo?->id,
                'fecha_chequeo' => $data['fecha_chequeo'] ?? now()->toDateString(),
                'resultado' => $resultado,
                'observaciones' => $data['observaciones'] ?? null,
                'nueva_fecha_cumplimiento' => $data['nueva_fecha_cumplimiento'] ?? null,
                'user_id' => auth()->id(),
            ]);

            switch ($resultado) {
                case 'cumplido':
                    $acuerdo->update(['estado' => 'cumplido']);
                    break;

                case 'en_proceso':
                    $acuerdo->update([
                        'estado' => 'en_proceso',
                        'fecha_cumplimiento' => $data['nueva_fecha_cumplimiento'],
                        'consejo_chequeo_id' => $this->resolverConsejoParaFecha($data['nueva_fecha_cumplimiento'])?->id,
                    ]);
                    break;

                case 'extendido':
                    if (! $acuerdo->fecha_cumplimiento_original) {
                        $acuerdo->fecha_cumplimiento_original = $acuerdo->fecha_cumplimiento;
                    }
                    $nuevoConsejo = $this->resolverConsejoParaFecha($data['nueva_fecha_cumplimiento']);
                    $acuerdo->update([
                        'estado' => $acuerdo->es_fijo ? 'permanente' : 'pendiente',
                        'fecha_cumplimiento' => $data['nueva_fecha_cumplimiento'],
                        'fecha_cumplimiento_original' => $acuerdo->fecha_cumplimiento_original,
                        'consejo_chequeo_id' => $nuevoConsejo?->id,
                        'veces_extendido' => $acuerdo->veces_extendido + 1,
                    ]);
                    break;

                case 'no_cumplido':
                    $accion = $data['accion_no_cumplido'];
                    $update = [
                        'estado' => 'no_cumplido',
                        'veces_no_cumplido' => $acuerdo->veces_no_cumplido + 1,
                    ];

                    if ($accion === 'reprogramar') {
                        $nuevoConsejo = $this->resolverConsejoParaFecha($data['nueva_fecha_cumplimiento']);
                        $update['fecha_cumplimiento'] = $data['nueva_fecha_cumplimiento'];
                        $update['consejo_chequeo_id'] = $nuevoConsejo?->id;
                    } else {
                        $nuevaFecha = $data['nueva_fecha_cumplimiento'] ?? $acuerdo->fecha_cumplimiento;
                        $nuevoConsejo = $nuevaFecha ? $this->resolverConsejoParaFecha($nuevaFecha) : null;
                        $update['fecha_cumplimiento'] = $nuevaFecha;
                        $update['consejo_chequeo_id'] = $nuevoConsejo?->id;
                        $update['observaciones'] = trim(($acuerdo->observaciones ?? '') . ' [Marcado para traslado al año siguiente]');
                    }

                    $acuerdo->update($update);
                    break;
            }

            $this->notificarChequeo($acuerdo->fresh(), $chequeo, $resultado);

            return $chequeo;
        });
    }

    private function resolverConsejoParaFecha(string $fecha): ?ConsejoDireccion
    {
        $fechaLimite = Carbon::parse($fecha)->subDays($this->ventanaChequeoDias);

        return ConsejoDireccion::query()
            ->where('fecha_hora', '>=', $fechaLimite)
            ->where('tipo', 'ordinario')
            ->where('estado', '!=', 'cancelado')
            ->orderBy('fecha_hora')
            ->first();
    }

    /**
     * Notifica al responsable del acuerdo y al administrador.
     */
    private function notificarChequeo(Acuerdo $acuerdo, AcuerdoChequeo $chequeo, string $resultado): void
    {
        $destinatarios = collect();

        if ($acuerdo->responsable_id) {
            $responsable = \App\Models\User::find($acuerdo->responsable_id);
            if ($responsable) {
                $destinatarios->push($responsable);
            }
        }

        $admins = \App\Models\User::role(['administrador'])->get();
        $destinatarios = $destinatarios->merge($admins)->unique('id');

        $titulo = match ($resultado) {
            'cumplido' => "Acuerdo #{$acuerdo->numero} cumplido",
            'no_cumplido' => "Acuerdo #{$acuerdo->numero} NO cumplido",
            'extendido' => "Acuerdo #{$acuerdo->numero} extendido",
            'en_proceso' => "Acuerdo #{$acuerdo->numero} en proceso",
            default => "Chequeo del acuerdo #{$acuerdo->numero}",
        };

        $cuerpo = "Descripción: {$acuerdo->descripcion}\n"
            . "Resultado: {$resultado}\n"
            . "Fecha de cumplimiento: " . ($acuerdo->fecha_cumplimiento?->format('d/m/Y') ?? 'N/A') . "\n"
            . "Consejo de chequeo: " . ($acuerdo->consejoChequeo?->fecha_hora?->format('d/m/Y H:i') ?? 'Sin asignar') . "\n"
            . "Observaciones: " . ($chequeo->observaciones ?? '—');

        foreach ($destinatarios as $usuario) {
            \Filament\Notifications\Notification::make()
                ->title($titulo)
                ->body($cuerpo)
                ->icon('heroicon-o-clipboard-document-check')
                ->sendToDatabase($usuario);
        }
    }

    public function marcarVencidosYNotificar(): int
    {
        $hoy = now()->startOfDay();
        $vencidos = Acuerdo::whereIn('estado', ['pendiente', 'en_proceso'])
            ->where('fecha_cumplimiento', '<', $hoy)
            ->get();

        foreach ($vencidos as $acuerdo) {
            $this->notificarVencido($acuerdo);
        }

        return $vencidos->count();
    }

    private function notificarVencido(Acuerdo $acuerdo): void
    {
        $destinatarios = collect();
        if ($acuerdo->responsable_id) {
            $r = \App\Models\User::find($acuerdo->responsable_id);
            if ($r) {
                $destinatarios->push($r);
            }
        }
        $destinatarios = $destinatarios->merge(\App\Models\User::role(['administrador'])->get())->unique('id');

        foreach ($destinatarios as $usuario) {
            \Filament\Notifications\Notification::make()
                ->title("Acuerdo #{$acuerdo->numero} vencido")
                ->body("El acuerdo '{$acuerdo->descripcion}' venció el {$acuerdo->fecha_cumplimiento->format('d/m/Y')} y está pendiente de chequeo.")
                ->warning()
                ->sendToDatabase($usuario);
        }
    }

    public function acuerdosParaChequear(ConsejoDireccion $consejo)
    {
        $fecha = $consejo->fecha_hora->toDateString();
        $estadosVivos = config('planificacion.estados_vivos', ['pendiente', 'en_proceso', 'no_cumplido', 'permanente']);

        return Acuerdo::query()
            ->whereIn('estado', $estadosVivos)
            ->where(function ($q) use ($consejo, $fecha) {
                $q->where('consejo_chequeo_id', $consejo->id)
                  ->orWhere(function ($q2) use ($fecha) {
                      $q2->whereNull('consejo_chequeo_id')
                         ->where('fecha_cumplimiento', '<', $fecha);
                  });
            })
            ->whereDoesntHave('chequeos', function ($q) use ($consejo) {
                $q->where('consejo_direccion_id', $consejo->id);
            })
            ->orderBy('fecha_cumplimiento')
            ->orderBy('numero')
            ->get();
    }

    public function asignarConsejoDeChequeo(Acuerdo $acuerdo): void
    {
        if (! $acuerdo->fecha_cumplimiento) {
            return;
        }

        $fechaLimite = Carbon::parse($acuerdo->fecha_cumplimiento)
            ->subDays($this->ventanaChequeoDias);

        $consejo = ConsejoDireccion::where('fecha_hora', '>=', $fechaLimite)
            ->where('tipo', 'ordinario')
            ->where('estado', '!=', 'cancelado')
            ->orderBy('fecha_hora')
            ->first();

        $acuerdo->update(['consejo_chequeo_id' => $consejo?->id]);
    }

    public function abrirAnio(int $anio): array
    {
        return DB::transaction(function () use ($anio) {
            $trasladadosCreados = 0;
            $fijosCreados = 0;

            // 1. Trasladados del año anterior (prioridad: números 1..m)
            $anioAnterior = $anio - 1;
            $pendientes = Acuerdo::delAnio($anioAnterior)
                ->whereIn('estado', ['pendiente', 'en_proceso', 'no_cumplido', 'trasladado'])
                ->where('es_fijo', false)
                ->orderBy('numero')
                ->get();

            foreach ($pendientes as $pendiente) {
                $existeCopia = Acuerdo::where('acuerdo_padre_id', $pendiente->id)
                    ->where('anio', $anio)
                    ->exists();

                if ($existeCopia) {
                    continue;
                }

                $siguiente = (Acuerdo::where('anio', $anio)->max('numero') ?? 0) + 1;

                Acuerdo::create([
                    'consejo_direccion_id' => $pendiente->consejo_direccion_id,
                    'area_id' => $pendiente->area_id,
                    'descripcion' => $pendiente->descripcion,
                    'responsable_id' => $pendiente->responsable_id,
                    'fecha_creacion' => $pendiente->fecha_creacion,
                    'fecha_cumplimiento' => $pendiente->fecha_cumplimiento,
                    'fecha_cumplimiento_original' => $pendiente->fecha_cumplimiento_original,
                    'estado' => $pendiente->estado === 'trasladado' ? 'pendiente' : $pendiente->estado,
                    'tipo' => $pendiente->tipo,
                    'origen' => 'traslado',
                    'numero' => $siguiente,
                    'numero_anterior' => $pendiente->numero,
                    'anio' => $anio,
                    'es_fijo' => false,
                    'observaciones' => 'Trasladado desde ' . $anioAnterior . ' (acuerdo #' . $pendiente->numero . ')',
                    'acuerdo_padre_id' => $pendiente->id,
                ]);

                $pendiente->update(['estado' => 'trasladado']);

                $trasladadosCreados++;
            }

            // 2. Fijos (después de los trasladados)
            $plantillas = PlantillaConsejoAcuerdo::activos()
                ->orderBy('orden')
                ->orderBy('id')
                ->get();

            foreach ($plantillas as $plantilla) {
                $existe = Acuerdo::where('anio', $anio)
                    ->where('es_fijo', true)
                    ->where('descripcion', $plantilla->descripcion)
                    ->exists();

                if ($existe) {
                    continue;
                }

                $siguiente = (Acuerdo::where('anio', $anio)->max('numero') ?? 0) + 1;

                Acuerdo::create([
                    'consejo_direccion_id' => null,
                    'area_id' => $plantilla->area_id,
                    'descripcion' => $plantilla->descripcion,
                    'fecha_creacion' => now()->toDateString(),
                    'fecha_cumplimiento' => null,
                    'estado' => 'permanente',
                    'tipo' => 'permanente',
                    'origen' => 'fijo',
                    'numero' => $siguiente,
                    'anio' => $anio,
                    'es_fijo' => true,
                ]);

                $fijosCreados++;
            }

            return [
                'fijos_creados' => $fijosCreados,
                'trasladados_creados' => $trasladadosCreados,
                'anio' => $anio,
            ];
        });
    }

    /**
     * @deprecated Usar abrirAnio()
     */
    public function renumerarAnio(int $anioOrigen, int $anioDestino): array
    {
        return $this->abrirAnio($anioDestino);
    }
}