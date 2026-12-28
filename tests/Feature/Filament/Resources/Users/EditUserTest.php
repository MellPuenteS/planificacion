<?php

namespace Tests\Feature\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Area;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EditUserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_blank_password_keeps_existing_password_when_updating_user_area(): void
    {
        $permissions = collect(['view_any_user', 'update_user'])
            ->map(fn (string $name): Permission => Permission::create([
                'name' => $name,
                'guard_name' => 'web',
            ]));
        $administratorRole = Role::create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo($permissions);
        $area = Area::create(['name' => 'Comercial']);
        $user = User::factory()->create();
        $user->assignRole($administratorRole);
        $existingPassword = $user->password;
        $this->actingAs($user);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->assertSuccessful()
            ->fillForm([
                'area_id' => $area->id,
                'password' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($existingPassword, $user->fresh()->password);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'area_id' => $area->id,
        ]);
    }

    public function test_can_remove_all_permissions_from_a_user(): void
    {
        $administratorRole = Role::create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo([
            Permission::create(['name' => 'view_any_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'update_user', 'guard_name' => 'web']),
        ]);
        $viewPermission = Permission::create(['name' => 'view_plan_trabajo', 'guard_name' => 'web']);
        $trabajadorRole = Role::create([
            'name' => 'trabajador',
            'guard_name' => 'web',
        ]);

        $admin = User::factory()->create();
        $admin->assignRole($administratorRole);
        $this->actingAs($admin);

        $user = User::factory()->create();
        $user->assignRole($trabajadorRole);
        $user->givePermissionTo($viewPermission);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->assertSuccessful()
            ->fillForm([
                'permisos_ver_planificacion' => [],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($user->fresh()->hasDirectPermission('view_plan_trabajo'));
    }

    public function test_revoking_a_role_permission_from_one_user_does_not_affect_other_users_with_that_role(): void
    {
        $administratorRole = Role::create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo([
            Permission::create(['name' => 'view_any_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'update_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'view_any_plan_trabajo', 'guard_name' => 'web']),
            Permission::create(['name' => 'view_plan_trabajo', 'guard_name' => 'web']),
        ]);

        $admin = User::factory()->create();
        $admin->assignRole($administratorRole);
        $this->actingAs($admin);

        $otroUsuario = User::factory()->create();
        $otroUsuario->assignRole($administratorRole);

        $user = User::factory()->create();
        $user->assignRole($administratorRole);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->assertSuccessful()
            ->fillForm([
                'roles' => [$administratorRole->id],
                'permisos_ver_administracion' => [],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertFalse($user->can('view_any_user'));
        $this->assertTrue($user->can('view_plan_trabajo'));
        $this->assertTrue($otroUsuario->fresh()->can('view_any_user'));
        $this->assertTrue($otroUsuario->fresh()->can('update_user'));
    }

    public function test_assigning_a_role_on_edit_validates_the_array_of_selected_roles(): void
    {
        $administratorRole = Role::create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo([
            Permission::create(['name' => 'view_any_user', 'guard_name' => 'web']),
            Permission::create(['name' => 'update_user', 'guard_name' => 'web']),
        ]);
        $trabajadorRole = Role::create([
            'name' => 'trabajador',
            'guard_name' => 'web',
        ]);

        $admin = User::factory()->create();
        $admin->assignRole($administratorRole);
        $this->actingAs($admin);

        $user = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->assertSuccessful()
            ->fillForm([
                'roles' => [$trabajadorRole->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($user->fresh()->hasRole('trabajador'));
    }
}
