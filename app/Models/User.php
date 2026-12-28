<?php

namespace App\Models;

use App\Models\Chumano\Cargo;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'area_id', 'cargo_id', 'es_miembro_consejo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasRoles, Notifiable;

    protected $guard_name = 'web';

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && $this->hasAnyRole(['administrador', 'director', 'especialista', 'especialista_principal', 'trabajador']);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'cargo_id');
    }

    public function superior(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superior_id');
    }

    public function subordinados(): HasMany
    {
        return $this->hasMany(self::class, 'superior_id');
    }

    /**
     * Permisos que el usuario hereda de su rol pero que se le han revocado
     * de forma individual (no afecta al resto de usuarios con ese rol).
     */
    public function revokedPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_revoked_permissions');
    }

    /**
     * Un permiso heredado del rol que esté revocado para este usuario concreto
     * no cuenta como concedido.
     */
    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        $permission = $this->filterPermission($permission, $guardName);

        $tienePermiso = $this->hasDirectPermission($permission)
            || $this->hasPermissionViaRole($permission);

        if (! $tienePermiso) {
            return false;
        }

        return ! $this->loadMissing('revokedPermissions')->revokedPermissions
            ->contains($permission->getKeyName(), $permission->getKey());
    }

    /**
     * {@inheritdoc}
     */
    public function getAllPermissions(): Collection
    {
        $revokedIds = $this->loadMissing('revokedPermissions')->revokedPermissions->modelKeys();

        return $this->permissions
            ->merge($this->getPermissionsViaRoles())
            ->reject(fn (Permission $permission): bool => in_array($permission->getKey(), $revokedIds, false))
            ->unique('id')
            ->sort()
            ->values();
    }

    /**
     * Sincroniza el conjunto de permisos que debe tener el usuario.
     *
     * @param  array<int, string>  $nombresPermisos  Permisos marcados (efectivos).
     * @param  array<int, string>  $nombresGestionables  Permisos que el formulario puede quitar.
     */
    public function syncPermisosEfectivos(array $nombresPermisos, array $nombresGestionables): void
    {
        $this->syncPermissions($nombresPermisos);

        $nombresHeredados = $this->roles()
            ->with('permissions')
            ->get()
            ->flatMap(fn (Role $rol) => $rol->permissions->pluck('name'))
            ->unique()
            ->values()
            ->all();

        // Solo se revocan permisos que el formulario muestra: si el rol
        // incorpora un permiso nuevo que aún no está en la matriz, se conserva.
        $nombresRevocados = array_diff(
            array_intersect($nombresHeredados, $nombresGestionables),
            $nombresPermisos,
        );

        $this->revokedPermissions()->sync(
            Permission::query()->whereIn('name', array_values($nombresRevocados))->pluck('id')->all()
        );

        $this->unsetRelation('permissions');
        $this->unsetRelation('roles');
        $this->unsetRelation('revokedPermissions');
    }

    /**
     * Verifica si ya existe un usuario con el rol de especialista principal.
     * Excluye al usuario actual si se está editando.
     */
    public static function existeEspecialistaPrincipal(?int $excluirUserId = null): bool
    {
        return static::role('especialista_principal')
            ->when($excluirUserId, fn ($query) => $query->where('id', '!=', $excluirUserId))
            ->exists();
    }

    /**
     * Verifica si el usuario actual es administrador o especialista principal.
     */
    public function puedeExportarOrdenDelDia(): bool
    {
        return $this->hasAnyRole(['administrador', 'especialista_principal']);
    }

    /**
     * @return list<int>
     */
    public function subordinadoIds(): array
    {
        $rootId = (int) $this->getKey();
        $visitedIds = [$rootId => true];
        $pendingIds = [$rootId];
        $subordinateIds = [];

        while ($pendingIds !== []) {
            $descendantIds = self::query()
                ->whereIn('superior_id', $pendingIds)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
            $pendingIds = [];

            foreach ($descendantIds as $descendantId) {
                if (isset($visitedIds[$descendantId])) {
                    continue;
                }

                $visitedIds[$descendantId] = true;
                $subordinateIds[] = $descendantId;
                $pendingIds[] = $descendantId;
            }
        }

        return $subordinateIds;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'es_miembro_consejo' => 'boolean',
        ];
    }
    public function scopeMiembrosConsejo($query)
{
    return $query->where('es_miembro_consejo', true);
}
}
