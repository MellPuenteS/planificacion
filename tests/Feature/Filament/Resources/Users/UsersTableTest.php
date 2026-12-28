<?php

namespace Tests\Feature\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UsersTableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_users_table_shows_roles_and_effective_permissions(): void
    {
        $viewAnyUser = Permission::query()->create([
            'name' => 'view_any_user',
            'guard_name' => 'web',
        ]);
        $viewAnyActivity = Permission::query()->create([
            'name' => 'view_any_actividad',
            'guard_name' => 'web',
        ]);

        $administratorRole = Role::query()->create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $administratorRole->givePermissionTo($viewAnyUser);

        $specialistRole = Role::query()->create([
            'name' => 'especialista',
            'guard_name' => 'web',
        ]);
        $specialistRole->givePermissionTo($viewAnyActivity);

        $administrator = User::factory()->create();
        $administrator->assignRole($administratorRole);

        $specialist = User::factory()->create();
        $specialist->assignRole($specialistRole);

        $this->actingAs($administrator);

        Livewire::test(ListUsers::class)
            ->assertSuccessful()
            ->assertTableColumnExists('roles.name')
            ->assertTableColumnExists('permisos_efectivos')
            ->assertTableFilterExists('roles')
            ->assertCanSeeTableRecords([$administrator, $specialist])
            ->assertSee('especialista')
            ->assertSee('view_any_actividad');
    }
}
