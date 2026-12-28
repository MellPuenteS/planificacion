<?php

namespace Tests\Feature;

use App\Jobs\ProcessPlanificacionDocument;
use App\Models\ActividadCandidata;
use App\Models\DocumentoPlanificacion;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcessPlanificacionDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_extracts_a_local_csv_and_persists_structured_candidates_without_external_services(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(
            'documentos-planificacion/fuente.csv',
            "Objetivo;Actividad;Responsable;Departamento;Fecha;Indicador\n"
                ."Garantizar la estabilidad tecnológica;Mantenimiento preventivo de servidores;Especialista;Informática;Marzo 2027;Disponibilidad de servicios\n",
        );
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan institucional',
            'archivo_path' => 'documentos-planificacion/fuente.csv',
            'disco' => 'local',
            'mime_type' => 'text/csv',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'servidores',
            'excluir_duplicadas' => true,
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);

        app()->call([new ProcessPlanificacionDocument($document->id), 'handle']);

        $this->assertSame(DocumentoPlanificacion::ESTADO_REVISION, $document->fresh()->estado);
        $this->assertSame(1, ActividadCandidata::query()->where('documento_planificacion_id', $document->id)->count());
        $this->assertDatabaseHas('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'objetivo' => 'Garantizar la estabilidad tecnológica',
            'actividad' => 'Mantenimiento preventivo de servidores',
            'responsable' => 'Especialista',
            'departamento' => 'Informática',
            'periodo' => '2027-03',
            'indicador' => 'Disponibilidad de servicios',
            'entidad_detectada' => true,
            'seleccionada' => true,
            'estado' => ActividadCandidata::ESTADO_PENDIENTE,
        ]);
    }

    public function test_job_can_filter_the_keyword_in_a_specific_column(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(
            'documentos-planificacion/por-columna.csv',
            "Actividad;Responsable;Departamento\n"
                ."Mantenimiento preventivo de servidores;Especialista;Informática\n"
                ."Actualizar contratos;Mantenimiento;Jurídico\n",
        );
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan filtrado por responsable',
            'archivo_path' => 'documentos-planificacion/por-columna.csv',
            'disco' => 'local',
            'mime_type' => 'text/csv',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'mantenimiento',
            'columna_filtro' => 'responsable',
            'guardar_solo_coincidencias' => true,
            // Importación normal: el archivo se borra al terminar el análisis.
            'efimero' => false,
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);

        app()->call([new ProcessPlanificacionDocument($document->id), 'handle']);

        // «Mantenimiento» aparece en la actividad de la primera fila, pero la
        // columna elegida es «Responsable», así que solo se guarda la segunda.
        $this->assertDatabaseHas('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Actualizar contratos',
            'responsable' => 'Mantenimiento',
            'entidad_detectada' => true,
            'seleccionada' => true,
        ]);
        $this->assertDatabaseMissing('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Mantenimiento preventivo de servidores',
        ]);
    }

    public function test_job_builds_the_fixed_chapter_and_group_structure(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(
            'documentos-planificacion/plan.xlsx',
            file_get_contents(base_path('tests/Fixtures/plan_de_trabajo_ver.xlsx')),
        );
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan con estructura',
            'archivo_path' => 'documentos-planificacion/plan.xlsx',
            'disco' => 'local',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'file_size' => 1024,
            'anio' => 2025,
            'excluir_duplicadas' => true,
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);

        app()->call([new ProcessPlanificacionDocument($document->id), 'handle']);

        $this->assertSame(DocumentoPlanificacion::ESTADO_REVISION, $document->fresh()->estado);
        $this->assertGreaterThan(0, EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)->count());
        $this->assertGreaterThan(0, EstructuraPlanAnualNodo::query()->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)->count());
    }

    public function test_confidential_job_keeps_only_matches_and_deletes_the_source_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(
            'documentos-planificacion/confidencial.csv',
            "Actividad;Responsable;Departamento\n"
                ."Mantenimiento preventivo de servidores;Especialista;Informática\n"
                ."Actualizar contratos;Administración;Jurídico\n",
        );
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $document = DocumentoPlanificacion::query()->create([
            'subido_por' => $user->id,
            'nombre' => 'Plan confidencial',
            'archivo_path' => 'documentos-planificacion/confidencial.csv',
            'disco' => 'local',
            'mime_type' => 'text/csv',
            'file_size' => 1024,
            'anio' => 2027,
            'palabra_filtro' => 'servidores',
            'guardar_solo_coincidencias' => true,
            'eliminar_archivo_origen' => true,
            // Importación normal (no efímera): el archivo se destruye aquí.
            'efimero' => false,
            'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
        ]);

        app()->call([new ProcessPlanificacionDocument($document->id), 'handle']);

        $document->refresh();

        $this->assertSame(DocumentoPlanificacion::ESTADO_REVISION, $document->estado);
        $this->assertSame(2, $document->filas_leidas);
        $this->assertSame(1, $document->filas_guardadas);
        $this->assertNotNull($document->archivo_eliminado_en);
        $this->assertFalse($document->archivoDisponible());
        Storage::disk('local')->assertMissing('documentos-planificacion/confidencial.csv');

        $this->assertDatabaseHas('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Mantenimiento preventivo de servidores',
        ]);
        $this->assertDatabaseMissing('actividades_candidatas', [
            'documento_planificacion_id' => $document->id,
            'actividad' => 'Actualizar contratos',
        ]);
    }
}
