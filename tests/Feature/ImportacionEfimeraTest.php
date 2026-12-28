<?php

namespace Tests\Feature;

use App\Filament\Resources\DocumentoPlanificacions\DocumentoPlanificacionResource;
use App\Filament\Resources\DocumentoPlanificacions\Pages\ViewDocumentoPlanificacion;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\PlanTrabajo;
use App\Models\User;
use App\Services\DocumentPreviewText;
use App\Services\PurgeDocumentoPlanificacion;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ImportacionEfimeraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_ephemeral_documents_do_not_appear_in_the_resource_query(): void
    {
        $user = $this->administrator();

        $ephemeral = $this->document($user, ['efimero' => true]);
        $permanent = $this->document($user, ['efimero' => false, 'nombre' => 'Permanente']);

        $query = DocumentoPlanificacionResource::getEloquentQuery();

        $this->assertTrue($query->find($permanent->id) !== null);
        $this->assertNull($query->find($ephemeral->id));
    }

    public function test_saving_an_ephemeral_import_generates_the_plan_and_purges_everything(): void
    {
        Storage::fake('local');

        $user = $this->administrator();
        $document = $this->document($user, [
            'efimero' => true,
            'archivo_path' => 'documentos-planificacion/confidencial.csv',
            'mime_type' => 'text/csv',
            'expira_en' => now()->addHour(),
        ]);

        Storage::disk('local')->put(
            'documentos-planificacion/confidencial.csv',
            "Actividad;Responsable\nInspección confidencial;Especialista\n",
        );

        $candidate = $this->candidate($document, 'Inspección confidencial', [
            'estado' => ActividadCandidata::ESTADO_APROBADA,
        ]);

        $plan = $this->plan($user, 2026);

        // La previsualización deja el texto en cache: no debe sobrevivir.
        app(DocumentPreviewText::class)->previsualizar($document->fresh());

        $this->actingAs($user);

        Livewire::test(ViewDocumentoPlanificacion::class, [
            'record' => $document->getKey(),
        ])
            ->call('guardarImportacionEfimera', $plan->id);

        $this->assertModelMissing($document);
        $this->assertModelMissing($candidate);
        Storage::disk('local')->assertMissing('documentos-planificacion/confidencial.csv');
        $this->assertSame(
            1,
            $plan->actividades()->where('descripcion', 'Inspección confidencial')->count(),
        );
        $this->assertDatabaseCount('documentos_planificacion', 0);
        $this->assertDatabaseCount('actividades_candidatas', 0);
    }

    public function test_expired_ephemeral_import_purges_itself_when_opened(): void
    {
        Storage::fake('local');

        $user = $this->administrator();
        $document = $this->document($user, [
            'efimero' => true,
            'archivo_path' => 'documentos-planificacion/caducado.csv',
            'mime_type' => 'text/csv',
            'expira_en' => now()->subMinute(),
        ]);

        Storage::disk('local')->put('documentos-planificacion/caducado.csv', 'contenido confidencial');

        $this->actingAs($user);

        Livewire::test(ViewDocumentoPlanificacion::class, [
            'record' => $document->getKey(),
        ])->assertNotFound();

        $this->assertModelMissing($document);
        Storage::disk('local')->assertMissing('documentos-planificacion/caducado.csv');
    }

    public function test_discarding_an_ephemeral_import_purges_without_generating_a_plan(): void
    {
        Storage::fake('local');

        $user = $this->administrator();
        $document = $this->document($user, [
            'efimero' => true,
            'archivo_path' => 'documentos-planificacion/descartar.csv',
            'mime_type' => 'text/csv',
            'expira_en' => now()->addHour(),
        ]);

        Storage::disk('local')->put('documentos-planificacion/descartar.csv', 'contenido confidencial');
        $this->candidate($document, 'Actividad que no se guarda');

        $plan = $this->plan($user, 2026);

        $this->actingAs($user);

        Livewire::test(ViewDocumentoPlanificacion::class, [
            'record' => $document->getKey(),
        ])
            ->call('descartarImportacionEfimera')
            ->assertRedirect();

        $this->assertModelMissing($document);
        $this->assertDatabaseCount('actividades_candidatas', 0);
        Storage::disk('local')->assertMissing('documentos-planificacion/descartar.csv');
        $this->assertSame(0, $plan->actividades()->count());
    }

    public function test_purge_service_removes_file_candidates_and_cached_preview(): void
    {
        Storage::fake('local');

        $user = $this->administrator();
        $document = $this->document($user, [
            'efimero' => true,
            'archivo_path' => 'documentos-planificacion/servicio.csv',
            'mime_type' => 'text/csv',
        ]);

        Storage::disk('local')->put('documentos-planificacion/servicio.csv', 'texto privado');
        $candidate = $this->candidate($document, 'Actividad privada');

        app(DocumentPreviewText::class)->previsualizar($document->fresh());

        app(PurgeDocumentoPlanificacion::class)->purge($document);

        $this->assertModelMissing($document);
        $this->assertModelMissing($candidate);
        Storage::disk('local')->assertMissing('documentos-planificacion/servicio.csv');
        $this->assertDatabaseCount('candidata_ocurrencias', 0);
    }

    private function administrator(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);

        foreach ([
            'view_any_documento_planificacion',
            'create_documento_planificacion',
            'update_actividad_candidata',
        ] as $permission) {
            Permission::query()->firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function plan(User $user, int $anio): PlanTrabajo
    {
        return PlanTrabajo::query()->create([
            'tipo' => PlanTrabajo::TIPO_GENERAL,
            'ambito' => PlanTrabajo::AMBITO_ENTIDAD,
            'anio' => $anio,
            'mes' => null,
            'usuario_id' => $user->id,
            'area_id' => null,
            'estado' => 'borrador',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function document(User $user, array $overrides = []): DocumentoPlanificacion
    {
        return DocumentoPlanificacion::query()->create(array_merge([
            'subido_por' => $user->id,
            'nombre' => 'Plan confidencial',
            'archivo_path' => 'documentos-planificacion/plan.csv',
            'disco' => 'local',
            'mime_type' => 'text/csv',
            'file_size' => 2048,
            'anio' => 2026,
            'efimero' => false,
            'estado' => DocumentoPlanificacion::ESTADO_REVISION,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function candidate(DocumentoPlanificacion $document, string $actividad, array $overrides = []): ActividadCandidata
    {
        return ActividadCandidata::query()->create(array_merge([
            'documento_planificacion_id' => $document->id,
            'objetivo' => '',
            'actividad' => $actividad,
            'categoria' => 'activity',
            'nivel' => 'actividad',
            'grupo' => 'I. TRABAJO POLÍTICO',
            'subgrupo' => 'UJC',
            'estado' => ActividadCandidata::ESTADO_APROBADA,
            'seleccionada' => true,
            'contenido_hash' => hash('sha256', $actividad.'-'.$document->id.'-'.mt_rand()),
        ], $overrides));
    }
}
