<?php

namespace Tests\Feature;

use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Areas\Pages\EditArea;
use App\Filament\Resources\Areas\RelationManagers\CargosRelationManager;
use App\Models\Area;
use App\Models\Chumano\Cargo;
use App\Models\Chumano\EscalaSalarial;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AreaCargoRelationManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_administrator_can_view_cargo_and_staffing_details_on_an_area(): void
    {
        $permissions = collect(['view_any_area', 'update_area'])
            ->map(fn (string $name): Permission => Permission::create([
                'name' => $name,
                'guard_name' => 'web',
            ]));
        $role = Role::create([
            'name' => 'administrador',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permissions);

        $administrator = User::factory()->create();
        $administrator->assignRole($role);

        $area = Area::create(['name' => 'Dirección comercial']);
        $cargo = Cargo::create(['name' => 'Especialista de prueba']);
        $escala = EscalaSalarial::create([
            'grupo' => 'XVI',
            'name' => 'Grupo XVI',
        ]);

        $area->cargos()->attach($cargo->id, [
            'plazas' => 3,
            'categoria_ocupacional' => 'T',
            'nivel_escolar' => 'NS',
            'escala_salarial_id' => $escala->id,
            'admin' => false,
        ]);

        $assignment = $area->cargos()->firstOrFail()->pivot;

        $this->assertSame(3, $assignment->plazas);
        $this->assertSame('XVI', $assignment->escalaSalarial->grupo);
        $this->assertContains(CargosRelationManager::class, AreaResource::getRelations());

        $this->actingAs($administrator);

        Livewire::test(EditArea::class, ['record' => $area->getRouteKey()])
            ->assertSuccessful();
    }
}
