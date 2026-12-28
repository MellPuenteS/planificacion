<?php

namespace App\Actions;

use App\Models\Acuerdo;
use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Queue\ShouldQueue;

class SyncAgreementNotifications implements ShouldQueue
{
    /**
     * Sincroniza las notificaciones de un acuerdo.
     *
     * Estrategia:
     *  1. Borra las notificaciones PENDIENTES del acuerdo (las ya enviadas/leídas
     *     se conservan como histórico).
     *  2. Si el consejo ya pasó, no genera recordatorios futuros.
     *  3. Genera 5 avisos por destinatario.
     *  4. Destinatarios: directores y especialistas del área del acuerdo
     *     + el responsable del acuerdo.
     */
    public function handle(Acuerdo $acuerdo): void
    {
        $acuerdo->loadMissing('consejoDireccion');

        $fechaConsejo = $acuerdo->consejoDireccion?->fecha_hora;

        // Sin consejo o consejo pasado → limpiamos pendientes y no generamos nada.
        if (! $fechaConsejo || $fechaConsejo->isPast()) {
            $acuerdo->notificaciones()
                ->where('estado', Notificacion::ESTADO_PENDIENTE)
                ->delete();

            return;
        }

        $avisos = [
            ['tipo' => Notificacion::TIPO_ACUERDO_REGISTRADO,   'fecha' => now()],
            ['tipo' => Notificacion::TIPO_RECORDATORIO_7_DIAS,  'fecha' => $fechaConsejo->copy()->subDays(7)],
            ['tipo' => Notificacion::TIPO_RECORDATORIO_3_DIAS,  'fecha' => $fechaConsejo->copy()->subDays(3)],
            ['tipo' => Notificacion::TIPO_RECORDATORIO_1_DIA,   'fecha' => $fechaConsejo->copy()->subDay()],
            ['tipo' => Notificacion::TIPO_RECORDATORIO_2_HORAS, 'fecha' => $fechaConsejo->copy()->subHours(2)],
        ];

        // Destinatarios: directores/especialistas del área + responsable del acuerdo.
        $usuarios = User::query()
            ->where(function ($q) use ($acuerdo): void {
                $q->where('area_id', $acuerdo->area_id)
                  ->role(['director', 'especialista']);
            })
            ->when($acuerdo->responsable_id, function ($q) use ($acuerdo): void {
                $q->orWhere('id', $acuerdo->responsable_id);
            })
            ->get();

        DB::transaction(function () use ($acuerdo, $usuarios, $avisos): void {
            // 1. Limpiar pendientes del acuerdo (histórico enviado/leído se conserva).
            $acuerdo->notificaciones()
                ->where('estado', Notificacion::ESTADO_PENDIENTE)
                ->delete();

            // 2. Recrear.
            foreach ($usuarios as $usuario) {
                foreach ($avisos as $aviso) {
                    $fechaAviso = Carbon::parse($aviso['fecha']);

                    // Los recordatorios ya pasados no se crean.
                    if ($aviso['tipo'] !== Notificacion::TIPO_ACUERDO_REGISTRADO && $fechaAviso->isPast()) {
                        continue;
                    }

                    Notificacion::query()->create([
                        'consejo_direccion_id' => $acuerdo->consejo_direccion_id,
                        'acuerdo_id' => $acuerdo->id,
                        'usuario_id' => $usuario->id,
                        'tipo_alerta' => $aviso['tipo'],
                        'fecha_envio' => $fechaAviso,
                        'canal' => 'panel',
                        'estado' => Notificacion::ESTADO_PENDIENTE,
                        'mensaje' => $aviso['tipo'] === Notificacion::TIPO_ACUERDO_REGISTRADO
                            ? "Nuevo acuerdo del consejo: {$acuerdo->descripcion}"
                            : "Recordatorio del acuerdo: {$acuerdo->descripcion}",
                    ]);
                }
            }
        });
    }
}