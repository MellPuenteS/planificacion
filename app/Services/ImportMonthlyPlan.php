<?php

namespace App\Services;

use App\Models\DocumentoPlanificacion;
use App\Models\Objetivo;
use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportMonthlyPlan
{
    /**
     * @param  array{
     *     mes: int,
     *     anio: int,
     *     aprobado_por: string|null,
     *     aprobado_por_cargo: string|null,
     *     elaborado_por: string|null,
     *     elaborado_por_cargo: string|null,
     *     tareas: list<array{descripcion: string, lineamiento: string|null}>,
     *     dias: list<array{fecha: string, etiqueta: string, titular: string|null, bloques: list<array{hora_inicio: string|null, hora_fin: string|null, descripcion: string}>}>,
     *     warnings: list<string>
     * }  $parsed
     * @return array{plan: PlanTrabajo, plan_mes: PlanMes, tareas: int, items: int}
     */
    public function import(DocumentoPlanificacion $document, array $parsed, ?User $user = null): array
    {
        $user ??= $document->usuario;

        if (! $user instanceof User) {
            throw new RuntimeException('No se pudo determinar el trabajador al que pertenece el plan mensual.');
        }

        return DB::transaction(function () use ($user, $parsed): array {
            $plan = PlanTrabajo::query()->firstOrCreate(
                [
                    'usuario_id' => $user->id,
                    'anio' => $parsed['anio'],
                    'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
                ],
                [
                    'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
                    'area_id' => $user->area_id,
                    'mes' => null,
                    'estado' => PlanMes::ESTADO_BORRADOR,
                ],
            );

            $planMes = PlanMes::query()->updateOrCreate(
                [
                    'plan_trabajo_id' => $plan->id,
                    'mes' => $parsed['mes'],
                ],
                [
                    'tipo' => PlanMes::TIPO_INDIVIDUAL,
                    'elaborado_por' => $parsed['elaborado_por'] ?? $user->name,
                    'elaborado_por_cargo' => $parsed['elaborado_por_cargo'],
                    'aprobado_por' => $parsed['aprobado_por'],
                    'aprobado_por_cargo' => $parsed['aprobado_por_cargo'],
                    'estado' => PlanMes::ESTADO_BORRADOR,
                ],
            );

            $tasks = 0;

            foreach ($parsed['tareas'] as $index => $task) {
                Objetivo::query()->updateOrCreate(
                    [
                        'plan_trabajo_id' => $plan->id,
                        'plan_mes_id' => $planMes->id,
                        'descripcion' => $task['descripcion'],
                    ],
                    [
                        'tipo' => Objetivo::TIPO_TAREA,
                        'lineamiento' => $task['lineamiento'],
                        'orden' => $index,
                    ],
                );
                $tasks++;
            }

            $items = 0;

            foreach ($parsed['dias'] as $day) {
                if (is_string($day['titular']) && trim($day['titular']) !== '') {
                    $this->storeItem($planMes, [
                        'hora_inicio' => null,
                        'hora_fin' => null,
                        'descripcion' => trim($day['titular']),
                    ], true, $day['fecha']);
                    $items++;
                }

                foreach ($day['bloques'] as $block) {
                    $description = trim($block['descripcion']);

                    if ($description === '') {
                        continue;
                    }

                    $this->storeItem($planMes, [
                        'hora_inicio' => $block['hora_inicio'],
                        'hora_fin' => $block['hora_fin'],
                        'descripcion' => $description,
                    ], false, $day['fecha']);
                    $items++;
                }
            }

            return [
                'plan' => $plan,
                'plan_mes' => $planMes,
                'tareas' => $tasks,
                'items' => $items,
            ];
        });
    }

    /**
     * @param  array{hora_inicio: string|null, hora_fin: string|null, descripcion: string}  $item
     */
    private function storeItem(PlanMes $planMes, array $item, bool $isTitular, string $date): void
    {
        $query = PlanItem::query()
            ->where('plan_mes_id', $planMes->id)
            ->whereDate('fecha', $date)
            ->where('descripcion', $item['descripcion']);

        if ($item['hora_inicio'] === null) {
            $query->whereNull('hora_inicio');
        } else {
            $query->where('hora_inicio', $item['hora_inicio']);
        }

        $existing = $query->first();

        if ($existing instanceof PlanItem) {
            $existing->update([
                'hora_fin' => $item['hora_fin'],
                'es_titular' => $isTitular,
            ]);

            return;
        }

        PlanItem::query()->create([
            'plan_mes_id' => $planMes->id,
            'fecha' => $date,
            'hora_inicio' => $item['hora_inicio'],
            'hora_fin' => $item['hora_fin'],
            'descripcion' => $item['descripcion'],
            'es_titular' => $isTitular,
            'estado' => PlanItem::ESTADO_PENDIENTE,
        ]);
    }
}
