<?php

namespace Tests\Feature\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreateUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_can_create_user_with_role_and_selected_permissions(): void
    {
        $administratorRole = Role::create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo([
            Permission::create(['name' => 'view_any_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'create_user', 'guard_name' => 'web']),
        ]);
        $trabajadorRole = Role::create([
            'name' => 'trabajador',
            'guard_name' => 'web',
        ]);

        $admin = User::factory()->create();
        $admin->assignRole($administratorRole);
        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->assertSuccessful()
            ->fillForm([
                'name' => 'Usuario Nuevo',
                'email' => 'usuario.nuevo@example.com',
                'password' => 'password-segura',
                'roles' => [$trabajadorRole->id],
                'permisos_ver_administracion' => ['view_any_user'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'usuario.nuevo@example.com')->firstOrFail();

        $this->assertTrue($user->hasRole('trabajador'));
        $this->assertTrue($user->hasDirectPermission('view_any_user'));
    }

    public function test_selecting_a_role_prefills_its_permissions(): void
    {
        $administratorRole = Role::create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo([
            Permission::create(['name' => 'view_any_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'create_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'view_plan_trabajo', 'guard_name' => 'web']),
            Permission::create(['name' => 'create_plan_trabajo', 'guard_name' => 'web']),
        ]);
        $directorRole = Role::create([
            'name' => 'director',
            'guard_name' => 'web',
        ]);
        $directorRole->givePermissionTo([
            Permission::where('name', 'view_plan_trabajo')->first(),
            Permission::where('name', 'create_plan_trabajo')->first(),
        ]);

        $admin = User::factory()->create();
        $admin->assignRole($administratorRole);
        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->assertSuccessful()
            ->fillForm(['roles' => [$directorRole->id]])
            ->assertFormSet([
                'permisos_ver_planificacion' => ['view_plan_trabajo'],
                'permisos_crear_planificacion' => ['create_plan_trabajo'],
                'permisos_ver_administracion' => [],
            ]);
    }

    public function test_a_new_administrator_can_have_the_user_management_permissions_removed(): void
    {
        $administratorRole = Role::create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo([
            Permission::create(['name' => 'view_any_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'create_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'view_any_plan_trabajo', 'guard_name' => 'web']),
            Permission::create(['name' => 'view_plan_trabajo', 'guard_name' => 'web']),
        ]);

        $admin = User::factory()->create();
        $admin->assignRole($administratorRole);
        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->assertSuccessful()
            ->fillForm([
                'name' => 'Administrador Limitado',
                'email' => 'limitado@example.com',
                'password' => 'password-segura',
                'roles' => [$administratorRole->id],
                // Quitamos los permisos de gestión de usuarios
                'permisos_ver_administracion' => [],
                'permisos_crear_administracion' => [],
                'permisos_editar_administracion' => [],
                'permisos_eliminar_administracion' => [],
                'permisos_ver_planificacion' => ['view_any_plan_trabajo', 'view_plan_trabajo'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'limitado@example.com')->firstOrFail();

        $this->assertTrue($user->hasRole('administrador'));
        $this->assertFalse($user->can('view_any_user'));
        $this->assertFalse($user->can('create_user'));
        $this->assertTrue($user->can('view_any_plan_trabajo'));
        $this->assertTrue($user->can('view_plan_trabajo'));

        // El rol no se modifica: el resto de administradores conserva sus permisos.
        $this->assertTrue($admin->fresh()->can('view_any_user'));
    }

    public function test_cannot_assign_especialista_principal_when_one_already_exists(): void
    {
        $administratorRole = Role::create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo([
            Permission::create(['name' => 'view_any_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'create_user', 'guard_name' => 'web']),
        ]);
        $especialistaPrincipalRole = Role::create([
            'name' => 'especialista_principal',
            'guard_name' => 'web',
        ]);

        $admin = User::factory()->create();
        $admin->assignRole($administratorRole);
        $existingSpecialist = User::factory()->create();
        $existingSpecialist->assignRole($especialistaPrincipalRole);
        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->assertSuccessful()
            ->fillForm([
                'name' => 'Otro Especialista',
                'email' => 'otro.especialista@example.com',
                'password' => 'password-segura',
                'roles' => [$especialistaPrincipalRole->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['roles']);

        $this->assertDatabaseMissing('users', ['email' => 'otro.especialista@example.com']);
    }
}
