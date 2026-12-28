<?php

namespace Tests\Feature\Filament\Resources;

use App\Filament\Resources\DocumentoPlanificacions\DocumentoPlanificacionResource;
use App\Filament\Resources\DocumentoPlanificacions\Pages\CreateDocumentoPlanificacion;
use App\Filament\Resources\DocumentoPlanificacions\Pages\ListDocumentoPlanificacions;
use App\Jobs\ProcessPlanificacionDocument;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentoPlanificacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_administrator_uploads_a_private_document_and_queues_analysis(): void
    {
        Storage::fake('local');
        Queue::fake([ProcessPlanificacionDocument::class]);
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $this->actingAs($administrator);
        $file = UploadedFile::fake()->createWithContent('programa.pdf', "%PDF-1.7\nPrograma anual");

        Livewire::test(CreateDocumentoPlanificacion::class)
            ->assertSuccessful()
            ->fillForm([
                'nombre' => 'Programa institucional 2027',
                'archivo_path' => $file,
                'anio' => 2027,
                'palabra_filtro' => 'servidores',
                'columna_filtro' => 'lugar_fuente',
                'excluir_duplicadas' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = DocumentoPlanificacion::query()->firstOrFail();

        $this->assertSame($administrator->id, $document->subido_por);
        $this->assertSame(2027, $document->anio);
        $this->assertSame('servidores', $document->palabra_filtro);
        $this->assertSame('lugar_fuente', $document->columna_filtro);
        $this->assertTrue($document->guardar_solo_coincidencias);
        // La importación efímera está activada por defecto: el archivo se
        // conserva mientras se trabaja y se destruye al pulsar guardar.
        $this->assertTrue($document->efimero);
        $this->assertFalse($document->eliminar_archivo_origen);
        $this->assertSame(DocumentoPlanificacion::ESTADO_CARGADO, $document->estado);
        Storage::disk('local')->assertExists($document->archivo_path);
        Queue::assertPushed(ProcessPlanificacionDocument::class, fn (ProcessPlanificacionDocument $job): bool => $job->documentId === $document->id);
    }

    public function test_administrator_can_upload_a_csv_document(): void
    {
        Storage::fake('local');
        Queue::fake([ProcessPlanificacionDocument::class]);
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $this->actingAs($administrator);
        $file = UploadedFile::fake()->createWithContent(
            'programa.csv',
            "Actividad;Responsable\nMantenimiento de servidores;Informática\n",
        );

        Livewire::test(CreateDocumentoPlanificacion::class)
            ->assertSuccessful()
            ->fillForm([
                'nombre' => 'Programa institucional en CSV',
                'archivo_path' => $file,
                'anio' => 2027,
                'palabra_filtro' => 'mantenimiento',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = DocumentoPlanificacion::query()->firstOrFail();

        $this->assertSame(DocumentoPlanificacion::ESTADO_CARGADO, $document->estado);
        Storage::disk('local')->assertExists($document->archivo_path);
        Queue::assertPushed(ProcessPlanificacionDocument::class, fn (ProcessPlanificacionDocument $job): bool => $job->documentId === $document->id);
    }

    public function test_local_upload_finishes_analysis_and_creates_filtered_candidates_immediately(): void
    {
        config(['app.env' => 'local']);
        Storage::fake('local');
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $this->actingAs($administrator);
        $file = UploadedFile::fake()->createWithContent(
            'programa.csv',
            "Actividad;Responsable\nMantenimiento preventivo de servidores;Informática\nActualizar contratos;Administración\n",
        );

        Livewire::test(CreateDocumentoPlanificacion::class)
            ->fillForm([
                'nombre' => 'Plan con filtro inmediato',
                'archivo_path' => $file,
                'anio' => 2027,
                'palabra_filtro' => 'mantenimiento',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = DocumentoPlanificacion::query()->firstOrFail();

        $this->assertSame(DocumentoPlanificacion::ESTADO_REVISION, $document->estado);
        $this->assertDatabaseHas('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Mantenimiento preventivo de servidores',
            'entidad_detectada' => true,
            'seleccionada' => true,
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
        ]);
        // Con la política confidencial activa por defecto, lo que no coincide
        // con el filtro no llega a la base de datos.
        $this->assertDatabaseMissing('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Actualizar contratos',
        ]);

        $this->assertSame(2, $document->filas_leidas);
        $this->assertSame(1, $document->filas_guardadas);
        // Con la importación efímera el archivo sigue vivo para trabajar en la
        // ventana; se borrará al guardar el plan.
        $this->assertNull($document->archivo_eliminado_en);
        Storage::disk('local')->assertExists($document->archivo_path);
    }

    public function test_administrator_can_upload_without_a_filter_keyword(): void
    {
        Storage::fake('local');
        Queue::fake([ProcessPlanificacionDocument::class]);
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $this->actingAs($administrator);
        $file = UploadedFile::fake()->createWithContent('programa.pdf', "%PDF-1.7\nPrograma anual");

        Livewire::test(CreateDocumentoPlanificacion::class)
            ->fillForm([
                'nombre' => 'Programa institucional 2027',
                'archivo_path' => $file,
                'anio' => 2027,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $document = DocumentoPlanificacion::query()->firstOrFail();

        $this->assertNull($document->palabra_filtro);
        Queue::assertPushed(ProcessPlanificacionDocument::class);
    }

    public function test_administrator_can_delete_a_source_document_file_and_its_review_candidates(): void
    {
        Storage::fake('local');
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
            'delete_documento_planificacion',
        ]);
        $document = $this->createDocument($administrator);
        Storage::disk('local')->put($document->archivo_path, 'document source');
        $candidate = $this->createCandidate($document);
        $this->actingAs($administrator);

        Livewire::test(ListDocumentoPlanificacions::class)
            ->callTableAction('eliminar', $document);

        $this->assertModelMissing($document);
        $this->assertModelMissing($candidate);
        Storage::disk('local')->assertMissing('documentos-planificacion/fuente.pdf');
    }

    public function test_document_table_links_to_the_candidate_preview_filtered_to_that_document(): void
    {
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $document = $this->createDocument($administrator);
        $this->actingAs($administrator);

        Livewire::test(ListDocumentoPlanificacions::class)
            ->assertTableActionExists('verActividades', fn ($action): bool => str_contains(
                $action->getUrl(),
                "filters%5Bdocumento_planificacion_id%5D%5Bvalue%5D={$document->id}",
            ), $document);
    }

    public function test_reprocessing_replaces_stale_candidates_and_queues_a_fresh_analysis(): void
    {
        Storage::fake('local');
        Queue::fake([ProcessPlanificacionDocument::class]);
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $document = $this->createDocument($administrator);
        Storage::disk('local')->put($document->archivo_path, 'document source');
        $candidate = $this->createCandidate($document);
        $this->actingAs($administrator);

        Livewire::test(ListDocumentoPlanificacions::class)
            ->callTableAction('reprocesar', $document);

        $this->assertModelMissing($candidate);
        $this->assertSame(DocumentoPlanificacion::ESTADO_CARGADO, $document->fresh()->estado);
        Queue::assertPushed(ProcessPlanificacionDocument::class, fn (ProcessPlanificacionDocument $job): bool => $job->documentId === $document->id);
    }

    public function test_reprocessing_is_hidden_when_the_source_file_was_deleted(): void
    {
        Storage::fake('local');
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $document = $this->createDocument($administrator);
        $document->forceFill(['archivo_eliminado_en' => now()])->save();
        $this->actingAs($administrator);

        Livewire::test(ListDocumentoPlanificacions::class)
            ->assertTableActionHidden('reprocesar', $document);
    }

    public function test_reprocessing_is_available_for_documents_stuck_in_procesando(): void
    {
        Storage::fake('local');
        Queue::fake([ProcessPlanificacionDocument::class]);
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $document = $this->createDocument($administrator);
        Storage::disk('local')->put($document->archivo_path, 'document source');
        $document->forceFill([
            'estado' => DocumentoPlanificacion::ESTADO_PROCESANDO,
            'updated_at' => now()->subMinutes(DocumentoPlanificacion::MINUTOS_MAXIMOS_PROCESANDO + 5),
        ])->save();
        $candidate = $this->createCandidate($document);
        $this->actingAs($administrator);

        Livewire::test(ListDocumentoPlanificacions::class)
            ->assertTableActionVisible('reprocesar', $document)
            ->callTableAction('reprocesar', $document);

        $this->assertModelMissing($candidate);
        $this->assertSame(DocumentoPlanificacion::ESTADO_CARGADO, $document->fresh()->estado);
        Queue::assertPushed(ProcessPlanificacionDocument::class, fn (ProcessPlanificacionDocument $job): bool => $job->documentId === $document->id);
    }

    public function test_reprocessing_is_hidden_while_a_recent_document_is_processing(): void
    {
        $administrator = $this->createUserWithRole('administrador', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $document = $this->createDocument($administrator);
        $document->forceFill([
            'estado' => DocumentoPlanificacion::ESTADO_PROCESANDO,
            'updated_at' => now()->subMinute(),
        ])->save();
        $this->actingAs($administrator);

        Livewire::test(ListDocumentoPlanificacions::class)
            ->assertTableActionHidden('reprocesar', $document);
    }

    private function createDocument(User $user): DocumentoPlanificacion
    {
        return DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Fuente de prueba',
            'archivo_path' => 'documentos-planificacion/fuente.pdf',
            'disco' => 'local',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'servidores',
            'estado' => DocumentoPlanificacion::ESTADO_REVISION,
        ]);
    }

    private function createCandidate(DocumentoPlanificacion $document): ActividadCandidata
    {
        return ActividadCandidata::query()->create([
            'documento_planificacion_id' => $document->id,
            'objetivo' => '',
            'actividad' => 'Revisar servidores',
            'categoria' => 'activity',
            'contenido_hash' => hash('sha256', 'delete candidate'),
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
        ]);
    }

    public function test_director_cannot_open_document_management_even_with_explicit_resource_permissions(): void
    {
        $director = $this->createUserWithRole('director', [
            'view_any_documento_planificacion',
            'create_documento_planificacion',
        ]);
        $this->actingAs($director);

        $this->assertFalse(DocumentoPlanificacionResource::canAccess());
        $this->assertFalse(DocumentoPlanificacionResource::canCreate());
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function createUserWithRole(string $roleName, array $permissionNames): User
    {
        $permissions = collect($permissionNames)
            ->map(fn (string $name): Permission => Permission::query()->create([
                'name' => $name,
                'guard_name' => 'web',
            ]));

        $role = Role::query()->create([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permissions);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
