<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // ==========================================
        // 1. DATOS MAESTROS
        // ==========================================
        $this->call([
            EscalaSalarialSeeder::class,
            CargosSeeder::class,
            AreaSeeder::class,
            AreaCargoSeeder::class,
        ]);

        // ==========================================
        // 2. PERMISOS (SPATIE)
        // ==========================================
        $resources = [
            'user',
            'area',
            'cargo',
            'plan_trabajo',
            'objetivo',
            'actividad',
            'consejo_direccion',
            'acuerdo',
            'plan_tema',
            'notificacion',
            'documento_planificacion',
            'actividad_candidata',
        ];

        $permissions = collect($resources)
            ->flatMap(fn (string $resource): array => [
                "view_any_{$resource}",
                "view_{$resource}",
                "create_{$resource}",
                "update_{$resource}",
                "delete_{$resource}",
            ])
            ->all();

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // ==========================================
        // 3. ROLES
        // ==========================================
        $planningPermissions = [
            'view_any_plan_trabajo',
            'view_plan_trabajo',
            'create_plan_trabajo',
            'update_plan_trabajo',
            'view_any_actividad',
            'view_actividad',
            'create_actividad',
            'update_actividad',
            'view_any_notificacion',
            'view_notificacion',
        ];

        $roles = [
            'administrador' => $permissions,
            'director' => $planningPermissions,
            'especialista' => $planningPermissions,
            'especialista_principal' => $planningPermissions,
            'trabajador' => $planningPermissions,
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ])->syncPermissions($rolePermissions);
        }

        // Migrar super_admin antiguo a administrador, si existe
        $superAdmin = Role::query()
            ->where('name', 'super_admin')
            ->where('guard_name', 'web')
            ->first();

        if ($superAdmin !== null) {
            $administrador = Role::findByName('administrador', 'web');

            User::query()
                ->role('super_admin')
                ->each(fn (User $user) => $user->assignRole($administrador));
        }

        // ==========================================
        // 4. USUARIO ADMINISTRADOR
        // ==========================================
        $this->call(AdminUserSeeder::class);
         // ==========================================
        // 5. MIEMBROS DEL CONSEJO DIRECCION
        // ==========================================

        $this->call(MiembrosConsejoSeeder::class);

        // ==========================================
        // 6. TRABAJADORES (600 usuarios con rol trabajador)
        // ==========================================
        $this->call(TrabajadoresSeeder::class);

        // ==========================================
        // 7. LIMPIEZA DE ROLES ANTIGUOS
        // ==========================================
        Role::query()
            ->whereIn('name', ['super_admin', 'secretaria', 'consejero'])
            ->get()
            ->each(fn (Role $role) => $role->delete());
    }
}