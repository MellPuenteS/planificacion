<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estructura_plan_anual_nodos', function (Blueprint $table): void {
            $table->unsignedInteger('ocurrencia')->default(1)->after('clave');
            $table->dropUnique('estructura_nodo_parent_clave_unique');
            $table->unique(
                ['parent_id', 'clave', 'ocurrencia'],
                'estructura_nodo_parent_clave_ocurrencia_unique',
            );
        });

        $chapter = DB::table('estructura_plan_anual_nodos')
            ->where('nivel', 'capitulo')
            ->where('nombre', 'I. TRABAJO POLÍTICO IDEOLÓGICO Y DE ORGANIZACIÓN DEL PARTIDO')
            ->first();

        if ($chapter === null) {
            return;
        }

        $groupKey = sha1('pcc');
        $groupRoute = rtrim((string) $chapter->ruta, '/').'/'.Str::slug('PCC');
        $groups = DB::table('estructura_plan_anual_nodos')
            ->where('parent_id', $chapter->id)
            ->where('clave', $groupKey)
            ->where('nivel', 'grupo')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        if ($groups->isEmpty()) {
            return;
        }

        if ($groups->count() === 1) {
            $existing = $groups->first();
            $existingIsFirst = (int) $existing->orden < 11;
            $this->setOccurrence(
                $existing,
                $existingIsFirst ? 1 : 2,
                $existingIsFirst ? 4 : 11,
                $groupRoute.($existingIsFirst ? '' : '-2'),
            );

            DB::table('estructura_plan_anual_nodos')->insert([
                'parent_id' => $chapter->id,
                'nivel' => 'grupo',
                'nombre' => 'PCC',
                'clave' => $groupKey,
                'ocurrencia' => $existingIsFirst ? 2 : 1,
                'orden' => $existingIsFirst ? 11 : 4,
                'ruta' => $groupRoute.($existingIsFirst ? '-2' : ''),
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $groups = DB::table('estructura_plan_anual_nodos')
            ->where('parent_id', $chapter->id)
            ->where('clave', $groupKey)
            ->where('nivel', 'grupo')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        foreach ($groups as $index => $group) {
            $occurrence = $index + 1;
            $order = $occurrence === 1 ? 4 : 11;
            $route = $groupRoute.($occurrence === 1 ? '' : '-'.$occurrence);

            $this->setOccurrence($group, $occurrence, $order, $route);
            $this->ensurePlanContainer($chapter, $group);
        }
    }

    public function down(): void
    {
        $hasRepeatedNodes = DB::table('estructura_plan_anual_nodos')
            ->select('parent_id', 'clave')
            ->groupBy('parent_id', 'clave')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasRepeatedNodes) {
            throw new RuntimeException(
                'Cannot roll back repeated annual structure nodes without removing plan data that may depend on them.',
            );
        }

        Schema::table('estructura_plan_anual_nodos', function (Blueprint $table): void {
            $table->dropUnique('estructura_nodo_parent_clave_ocurrencia_unique');
            $table->dropColumn('ocurrencia');
            $table->unique(['parent_id', 'clave'], 'estructura_nodo_parent_clave_unique');
        });
    }

    private function setOccurrence(object $node, int $occurrence, int $order, string $route): void
    {
        $oldRoute = (string) ($node->ruta ?? '');

        DB::table('estructura_plan_anual_nodos')
            ->where('id', $node->id)
            ->update([
                'ocurrencia' => $occurrence,
                'orden' => $order,
                'ruta' => $route,
                'updated_at' => now(),
            ]);

        if ($oldRoute === '' || $oldRoute === $route) {
            return;
        }

        foreach (DB::table('estructura_plan_anual_nodos')->where('id', '!=', $node->id)->get(['id', 'ruta']) as $descendant) {
            $descendantRoute = (string) ($descendant->ruta ?? '');

            if (str_starts_with($descendantRoute, $oldRoute.'/')) {
                DB::table('estructura_plan_anual_nodos')
                    ->where('id', $descendant->id)
                    ->update([
                        'ruta' => $route.substr($descendantRoute, strlen($oldRoute)),
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    private function ensurePlanContainer(object $chapter, object $group): void
    {
        $plans = DB::table('planes_trabajo')
            ->where('tipo', 'general')
            ->orderBy('id')
            ->get(['id']);

        foreach ($plans as $plan) {
            $chapterActivity = DB::table('actividades')
                ->where('plan_trabajo_id', $plan->id)
                ->where('estructura_nodo_id', $chapter->id)
                ->where('solo_lectura', true)
                ->first();

            if ($chapterActivity === null) {
                continue;
            }

            $container = DB::table('actividades')
                ->where('plan_trabajo_id', $plan->id)
                ->where('estructura_nodo_id', $group->id)
                ->first();

            if ($container === null) {
                $container = DB::table('actividades')
                    ->where('plan_trabajo_id', $plan->id)
                    ->where('parent_id', $chapterActivity->id)
                    ->whereNull('estructura_nodo_id')
                    ->where('nivel', 'grupo')
                    ->where('descripcion', 'PCC')
                    ->orderBy('orden')
                    ->first();
            }

            $values = [
                'plan_trabajo_id' => $plan->id,
                'estructura_nodo_id' => $group->id,
                'parent_id' => $chapterActivity->id,
                'capitulo' => $chapter->nombre,
                'grupo' => 'PCC',
                'subgrupo' => null,
                'descripcion' => 'PCC',
                'nivel' => 'grupo',
                'ruta' => $group->ruta,
                'orden' => $group->orden,
                'solo_lectura' => true,
                'estado' => 'pendiente',
                'updated_at' => now(),
            ];

            if ($container === null) {
                $values['created_at'] = now();
                DB::table('actividades')->insert($values);
            } else {
                DB::table('actividades')->where('id', $container->id)->update($values);
            }
        }
    }
};
