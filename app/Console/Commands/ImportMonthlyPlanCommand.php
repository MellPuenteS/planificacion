<?php

namespace App\Console\Commands;

use App\Models\DocumentoPlanificacion;
use App\Models\User;
use App\Services\DocumentTextExtractor;
use App\Services\ImportMonthlyPlan;
use App\Services\MonthlyPlanParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImportMonthlyPlanCommand extends Command
{
    protected $signature = 'planificacion:importar-plan-mensual
        {documento : ID del documento DOCX cargado o ruta a un archivo DOCX}
        {--usuario= : ID del trabajador al que pertenece el plan}
        {--anio= : Año de respaldo cuando el título del documento no lo indica}';

    protected $description = 'Importa un plan mensual individual desde un documento DOCX a su plan anual.';

    public function handle(
        DocumentTextExtractor $extractor,
        MonthlyPlanParser $parser,
        ImportMonthlyPlan $importer,
    ): int {
        $user = null;

        if ($this->option('usuario') !== null) {
            $user = User::query()->find($this->option('usuario'));

            if (! $user instanceof User) {
                $this->error('No se encontró el trabajador indicado.');

                return self::FAILURE;
            }
        }

        $argument = (string) $this->argument('documento');
        $temporaryPath = null;

        if (ctype_digit($argument)) {
            $document = DocumentoPlanificacion::query()->find((int) $argument);

            if (! $document instanceof DocumentoPlanificacion) {
                $this->error('No se encontró el documento indicado.');

                return self::FAILURE;
            }
        } else {
            if (! is_file($argument)) {
                $this->error("No se encontró el archivo «{$argument}».");

                return self::FAILURE;
            }

            if (! $user instanceof User) {
                $this->error('Para importar un archivo por ruta indique el trabajador con --usuario.');

                return self::FAILURE;
            }

            $temporaryPath = 'imports/'.Str::uuid().'.docx';
            Storage::disk('local')->put($temporaryPath, (string) file_get_contents($argument));

            $document = new DocumentoPlanificacion([
                'subido_por' => $user->id,
                'nombre' => basename($argument),
                'archivo_path' => $temporaryPath,
                'disco' => 'local',
                'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'file_size' => filesize($argument) ?: null,
                'anio' => (int) ($this->option('anio') ?: now()->format('Y')),
                'estado' => DocumentoPlanificacion::ESTADO_CARGADO,
            ]);
        }

        try {
            $parsed = $parser->parse(
                $extractor->extractDocxBlocks($document),
                $document->anio,
            );
            $result = $importer->import($document, $parsed, $user);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            if ($temporaryPath !== null) {
                Storage::disk('local')->delete($temporaryPath);
            }
        }

        foreach ($parsed['warnings'] as $warning) {
            $this->warn($warning);
        }

        $this->info(sprintf(
            'Plan mensual %02d/%d importado: %d tareas y %d entradas del calendario.',
            $result['plan_mes']->mes,
            $result['plan']->anio,
            $result['tareas'],
            $result['items'],
        ));

        return self::SUCCESS;
    }
}
