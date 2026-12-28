<?php

namespace App\Models\Chumano;

use App\AuditableTrait;
use App\Models\Acuerdo;
use App\Models\PlanTrabajo;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'parent_id', 'cla_id', 'legacy_area_id'])]
#[Table('chumano_areas')]
class Area extends Model
{
    use AuditableTrait, HasUlids;

    /**
     * @return array<string, string>
     */
    public static function options(?self $record = null): array
    {
        $areas = static::query()->get(['id', 'name', 'parent_id'])->keyBy('id');
        $children = [];

        foreach ($areas as $area) {
            if ($area->parent_id !== null) {
                $children[$area->parent_id][] = $area->id;
            }
        }

        $excludedIds = [];

        if ($record !== null) {
            $excludedIds[$record->id] = true;
            $pendingIds = [$record->id];

            while ($pendingIds !== []) {
                $parentId = array_pop($pendingIds);

                foreach ($children[$parentId] ?? [] as $childId) {
                    $excludedIds[$childId] = true;
                    $pendingIds[] = $childId;
                }
            }
        }

        $options = [];

        foreach ($areas as $area) {
            if (isset($excludedIds[$area->id])) {
                continue;
            }

            $path = [$area->name];
            $parentId = $area->parent_id;
            $visitedIds = [$area->id => true];

            while ($parentId !== null && isset($areas[$parentId]) && ! isset($visitedIds[$parentId])) {
                $parent = $areas[$parentId];
                array_unshift($path, $parent->name);
                $visitedIds[$parentId] = true;
                $parentId = $parent->parent_id;
            }

            $options[$area->id] = implode(' / ', $path);
        }

        return $options;
    }

    /**
     * @param  array<int, string>|string  $areaIds
     * @return list<string>
     */
    public static function idsWithDescendants(array|string $areaIds): array
    {
        $areas = static::query()->get(['id', 'parent_id']);
        $children = $areas->groupBy(fn (self $area): string => $area->parent_id ?? '');
        $pendingIds = $areas->pluck('id')->intersect(array_map('strval', (array) $areaIds))->values()->all();
        $result = [];

        while ($pendingIds !== []) {
            $areaId = (string) array_pop($pendingIds);

            if (in_array($areaId, $result, true)) {
                continue;
            }

            $result[] = $areaId;

            foreach ($children->get($areaId, []) as $child) {
                $pendingIds[] = (string) $child->id;
            }
        }

        return $result;
    }

    /**
     * Nombres de entidades y sus alias, para sugerir la palabra de filtro
     * en la carga del plan (sección 7 del esquema).
     *
     * @return list<string>
     */
    public static function filterSuggestions(): array
    {
        return static::query()
            ->with('aliases:id,area_id,alias')
            ->get(['id', 'name'])
            ->flatMap(fn (self $area): array => [
                $area->name,
                ...$area->aliases->pluck('alias')->all(),
            ])
            ->map(fn (string $name): string => trim($name))
            ->filter(fn (string $name): bool => $name !== '')
            ->values()
            ->unique()
            ->all();
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'parent_id');
    }

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class, 'parent_id');
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'area_id');
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(AreaAlias::class, 'area_id');
    }

    public function planesTrabajo(): HasMany
    {
        return $this->hasMany(PlanTrabajo::class, 'area_id');
    }

    public function acuerdos(): HasMany
    {
        return $this->hasMany(Acuerdo::class, 'area_id');
    }

    public function cargos(): BelongsToMany
    {
        return $this->belongsToMany(Cargo::class, 'chumano_area_cargo')
            ->using(AreaCargo::class)
            ->withPivot(['plazas', 'categoria_ocupacional', 'nivel_escolar', 'escala_salarial_id', 'admin'])
            ->withTimestamps();
    }
}
