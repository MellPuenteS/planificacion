<?php

namespace Tests\Feature\Filament;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TopNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_uses_top_navigation_with_group_dropdowns(): void
    {
        Filament::setCurrentPanel('admin');

        $this->assertTrue(Filament::getPanel('admin')->hasTopNavigation());

        $role = Role::query()->firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $response = $this->actingAs($user)->get('/admin');

        $response->assertOk();
        $response->assertSee('fi-body-has-top-navigation', false);
        $response->assertSee('fi-topbar-nav-groups', false);
        $response->assertSee('Planificación · Individual');
        $response->assertSee('fi-dropdown-panel', false);
        $response->assertSee('images/logo-empresa.png', false);
    }

    public function test_login_page_shows_the_company_logo(): void
    {
        Filament::setCurrentPanel('admin');

        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertSee('images/logo-empresa.png', false);
    }
}
