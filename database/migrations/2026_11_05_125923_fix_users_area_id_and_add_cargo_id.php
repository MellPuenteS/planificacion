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
        $areaIds = $this->copyLegacyAreas();

        // ⚠️ Se quitó 'acuerdos' porque esa tabla se crea el 17/12 ya con area_id en chumano_areas
        foreach (['users', 'planes_trabajo'] as $tableName) {
            $this->replaceAreaForeignKey($tableName, $areaIds);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->ulid('cargo_id')->nullable();
            $table->index('cargo_id');
            $table->foreign('cargo_id')
                ->references('id')->on('chumano_cargos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        $areaIds = DB::table('chumano_areas')
            ->whereNotNull('legacy_area_id')
            ->pluck('legacy_area_id', 'id')
            ->all();

        // ⚠️ Se quitó 'acuerdos' aquí también
        foreach (['users', 'planes_trabajo'] as $tableName) {
            $this->assertCanRestoreLegacyAreas($tableName, $areaIds);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['cargo_id']);
            $table->dropIndex(['cargo_id']);
            $table->dropColumn('cargo_id');
        });

        foreach (['users', 'planes_trabajo'] as $tableName) {
            $this->restoreLegacyAreaForeignKey($tableName, $areaIds);
        }
    }

    /**
     * @return array<int, string>
     */
    private function copyLegacyAreas(): array
    {
        $legacyAreas = DB::table('areas')->orderBy('id')->get();
        $existingAreaIds = DB::table('chumano_areas')
            ->whereNotNull('legacy_area_id')
            ->pluck('id', 'legacy_area_id')
            ->all();
        $areaIds = [];

        foreach ($legacyAreas as $legacyArea) {
            $areaIds[$legacyArea->id] = $existingAreaIds[$legacyArea->id] ?? (string) Str::ulid();
        }

        foreach ($legacyAreas as $legacyArea) {
            $attributes = [
                'name' => $legacyArea->nombre,
                'description' => $legacyArea->descripcion ?? null,
                'updated_at' => $legacyArea->updated_at ?? now(),
            ];

            if (isset($existingAreaIds[$legacyArea->id])) {
                DB::table('chumano_areas')
                    ->where('id', $areaIds[$legacyArea->id])
                    ->update($attributes);

                continue;
            }

            DB::table('chumano_areas')->insert([
                ...$attributes,
                'id' => $areaIds[$legacyArea->id],
                'parent_id' => null,
                'cla_id' => null,
                'legacy_area_id' => $legacyArea->id,
                'created_at' => $legacyArea->created_at ?? now(),
            ]);
        }

        if (Schema::hasColumn('areas', 'parent_id')) {
            foreach ($legacyAreas as $legacyArea) {
                if ($legacyArea->parent_id !== null && isset($areaIds[$legacyArea->parent_id])) {
                    DB::table('chumano_areas')
                        ->where('id', $areaIds[$legacyArea->id])
                        ->update(['parent_id' => $areaIds[$legacyArea->parent_id]]);
                }
            }
        }

        return $areaIds;
    }

    /**
     * @param  array<int, string>  $areaIds
     */
    private function replaceAreaForeignKey(string $tableName, array $areaIds): void
    {
        Schema::table($tableName, function (Blueprint $table) {
            $table->ulid('new_area_id')->nullable();
        });

        DB::table($tableName)
            ->select(['id', 'area_id'])
            ->orderBy('id')
            ->chunkById(500, function ($records) use ($areaIds, $tableName): void {
                foreach ($records as $record) {
                    if ($record->area_id === null) {
                        continue;
                    }

                    $newAreaId = $areaIds[$record->area_id] ?? null;

                    if ($newAreaId === null) {
                        throw new RuntimeException("No se pudo migrar el área [{$record->area_id}] de [{$tableName}].");
                    }

                    DB::table($tableName)
                        ->where('id', $record->id)
                        ->update(['new_area_id' => $newAreaId]);
                }
            });

        Schema::table($tableName, function (Blueprint $table) {
            $table->dropForeign(['area_id']);
            $table->dropColumn('area_id');
            $table->renameColumn('new_area_id', 'area_id');
        });

        if ($tableName !== 'users') {
            Schema::table($tableName, function (Blueprint $table) {
                $table->ulid('area_id')->nullable(false)->change();
            });
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            $table->index('area_id');
            $foreignKey = $table->foreign('area_id')
                ->references('id')->on('chumano_areas');

            if ($tableName === 'users') {
                $foreignKey->nullOnDelete();
            } else {
                $foreignKey->restrictOnDelete();
            }
        });
    }

    /**
     * @param  array<string, int>  $areaIds
     */
    private function assertCanRestoreLegacyAreas(string $tableName, array $areaIds): void
    {
        DB::table($tableName)
            ->select(['id', 'area_id'])
            ->whereNotNull('area_id')
            ->orderBy('id')
            ->chunkById(500, function ($records) use ($areaIds, $tableName): void {
                foreach ($records as $record) {
                    if (! isset($areaIds[$record->area_id])) {
                        throw new RuntimeException("No se puede revertir el área [{$record->area_id}] de [{$tableName}] porque no tiene equivalencia legacy.");
                    }
                }
            });
    }

    /**
     * @param  array<string, int>  $areaIds
     */
    private function restoreLegacyAreaForeignKey(string $tableName, array $areaIds): void
    {
        Schema::table($tableName, function (Blueprint $table) {
            $table->unsignedBigInteger('legacy_area_id_new')->nullable();
        });

        DB::table($tableName)
            ->select(['id', 'area_id'])
            ->whereNotNull('area_id')
            ->orderBy('id')
            ->chunkById(500, function ($records) use ($areaIds, $tableName): void {
                foreach ($records as $record) {
                    DB::table($tableName)
                        ->where('id', $record->id)
                        ->update(['legacy_area_id_new' => $areaIds[$record->area_id]]);
                }
            });

        Schema::table($tableName, function (Blueprint $table) {
            $table->dropForeign(['area_id']);
            $table->dropIndex(['area_id']);
            $table->dropColumn('area_id');
            $table->renameColumn('legacy_area_id_new', 'area_id');
        });

        if ($tableName !== 'users') {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('area_id')->nullable(false)->change();
            });
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            $foreignKey = $table->foreign('area_id')
                ->references('id')->on('areas');

            if ($tableName === 'users') {
                $foreignKey->nullOnDelete();
            } else {
                $foreignKey->restrictOnDelete();
            }
        });
    }
};