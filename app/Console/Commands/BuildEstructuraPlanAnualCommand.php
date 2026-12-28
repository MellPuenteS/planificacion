<?php

namespace App\Console\Commands;

use App\Models\DocumentoPlanificacion;
use App\Models\EstructuraPlanAnualNodo;
use App\Models\PlanTrabajo;
use App\Services\BuildEstructuraPlanAnual;
use App\Services\EnsurePlanEstructura;
use Illuminate\Console\Command;

class BuildEstructuraPlanAnualCommand extends Command
{
    protected $signature = 'planificacion:estructura-plan-anual
        {documento? : ID del documento analizado del que se toma la estructura}
        {--plan= : ID opcional de un Plan Anual RHD al que agregar la estructura}';

    protected $description = 'Construye la estructura fija (capítulos, grupos y subgrupos) del Plan Anual RHD y la aplica a los planes existentes.';

    public function handle(BuildEstructuraPlanAnual $builder, EnsurePlanEstructura $ensure): int
    {
        $document = null;

        if ($this->argument('documento') !== null) {
            $document = DocumentoPlanificacion::query()->find($this->argument('documento'));

            if (! $document instanceof DocumentoPlanificacion) {
                $this->error('No se encontró el documento indicado.');

                return self::FAILURE;
            }

            $nodos = $builder->build($document);

            $this->info("Estructura actualizada desde «{$document->nombre}»: {$nodos} nodos procesados.");
        } elseif (EstructuraPlanAnualNodo::query()->exists()) {
            $this->info('La estructura ya estaba construida; no se cargó ningún documento.');
        } else {
            // Sin documento explícito se toma el más reciente que tenga capítulos.
            $document = DocumentoPlanificacion::query()
                ->whereHas('actividadesCandidatas', fn ($query) => $query->where('categoria', 'chapter'))
                ->latest('id')
                ->first();

            if (! $document instanceof DocumentoPlanificacion) {
                $this->error('No hay ningún documento con capítulos para construir la estructura.');

                return self::FAILURE;
            }

            $nodos = $builder->build($document);

            $this->info("Estructura construida desde «{$document->nombre}»: {$nodos} nodos procesados.");
        }

        $this->info(sprintf(
            'Nodos en la estructura: %d (capítulos %d, grupos %d, subgrupos %d).',
            EstructuraPlanAnualNodo::query()->whereNull('plan_trabajo_id')->count(),
            EstructuraPlanAnualNodo::query()->whereNull('plan_trabajo_id')->where('nivel', EstructuraPlanAnualNodo::NIVEL_CAPITULO)->count(),
            EstructuraPlanAnualNodo::query()->whereNull('plan_trabajo_id')->where('nivel', EstructuraPlanAnualNodo::NIVEL_GRUPO)->count(),
            EstructuraPlanAnualNodo::query()->whereNull('plan_trabajo_id')->where('nivel', EstructuraPlanAnualNodo::NIVEL_SUBGRUPO)->count(),
        ));

        $planes = PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->when($this->option('plan') !== null, fn ($query) => $query->whereKey($this->option('plan')))
            ->orderBy('anio')
            ->get();

        foreach ($planes as $plan) {
            $creados = $ensure->ensure($plan);

            $this->line("Plan {$plan->anio} (#{$plan->id}): {$creados} filas de estructura creadas.");
        }

        return self::SUCCESS;
    }
}
