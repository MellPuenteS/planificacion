<?php

namespace Tests\Feature\Filament\Resources;

use App\Filament\Resources\Puntualizacions\Pages\CreatePuntualizacion;
use App\Filament\Resources\Puntualizacions\Pages\EditPuntualizacion;
use App\Filament\Resources\Puntualizacions\Pages\ListPuntualizaciones;
use App\Filament\Resources\Puntualizacions\PuntualizacionResource;
use App\Filament\Resources\Puntualizacions\RelationManagers\PuntualizacionItemsRelationManager;
use App\Models\Area;
use App\Models\Puntualizacion;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PuntualizacionResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_administrator_sees_every_puntualizacion(): void
    {
        $administrator = $this->createUserWithRole('administrador');
        $own = $this->createPuntualizacion(11);
        $other = $this->createPuntualizacion(12);

        $this->actingAs($administrator);

        Livewire::test(ListPuntualizaciones::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$own, $other]);
    }

    public function test_director_only_sees_the_puntualizaciones_of_their_area(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $otherArea = Area::create(['name' => 'Finanzas']);
        $director = $this->createUserWithRole('director', $area);

        $own = $this->createPuntualizacion(11, $area);
        $foreign = $this->createPuntualizacion(11, $otherArea);

        $this->actingAs($director);

        Livewire::test(ListPuntualizaciones::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$foreign]);
    }

    public function test_specialist_cannot_access_the_puntualizacion_section(): void
    {
        $specialist = $this->createUserWithRole('especialista');

        $this->actingAs($specialist);

        $this->assertFalse(PuntualizacionResource::canAccess());
        $this->assertSame([], PuntualizacionResource::getEloquentQuery()->pluck('id')->all());
    }

    public function test_director_creates_a_puntualizacion_for_their_own_area(): void
    {
        $area = Area::create(['name' => 'Comercial']);
        $director = $this->createUserWithRole('director', $area);

        $this->actingAs($director);

        Livewire::test(CreatePuntualizacion::class)
            ->fillForm([
                'anio' => 2026,
                'mes' => 11,
                'estado' => Puntualizacion::ESTADO_BORRADOR,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $puntualizacion = Puntualizacion::query()->firstOrFail();

        $this->assertSame($area->id, $puntualizacion->area_id);
        $this->assertSame(11, $puntualizacion->mes);
        $this->assertSame($director->name, $puntualizacion->elaborado_por);
    }

    public function test_edit_page_shows_the_planned_and_punctualized_columns(): void
    {
        $administrator = $this->createUserWithRole('administrador');
        $puntualizacion = $this->createPuntualizacion(11);

        $puntualizacion->items()->create([
            'numero' => '3',
            'descripcion' => 'Reunión del comité',
            'fecha_planificada' => '2026-11-10',
            'hora_planificada' => '09:00',
            'lugar_planificado' => 'Salón de actos',
            'modificacion' => 'M',
            'fecha_puntualizada' => '2026-11-17',
            'hora_puntualizada' => '10:00',
            'lugar_puntualizado' => 'Despacho',
            'dirigente' => 'Jefe de área',
            'participantes' => 'Dirección, UJC',
        ]);

        $this->actingAs($administrator);

        Livewire::test(EditPuntualizacion::class, ['record' => $puntualizacion->id])
            ->assertSuccessful()
            ->assertSee('Período que se puntualiza')
            ->assertSee('Firmas');

        Livewire::test(PuntualizacionItemsRelationManager::class, [
            'ownerRecord' => $puntualizacion,
            'pageClass' => EditPuntualizacion::class,
        ])
            ->assertSuccessful()
            ->assertSee('Fecha plan.')
            ->assertSee('Modificación')
            ->assertSee('Fecha punt.')
            ->assertCanSeeTableRecords($puntualizacion->items()->get());
    }

    private function createUserWithRole(string $roleName, ?Area $area = null): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo([
            $this->permission('view_any_plan_trabajo'),
            $this->permission('create_plan_trabajo'),
            $this->permission('update_plan_trabajo'),
            $this->permission('delete_plan_trabajo'),
        ]);

        $user = User::factory()->create([
            'area_id' => $area?->id,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function permission(string $name): Permission
    {
        return Permission::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    private function createPuntualizacion(int $mes, ?Area $area = null): Puntualizacion
    {
        return Puntualizacion::query()->create([
            'area_id' => $area?->id,
            'anio' => 2026,
            'mes' => $mes,
            'estado' => Puntualizacion::ESTADO_BORRADOR,
        ]);
    }
}
