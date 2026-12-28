<?php

namespace App\Services;

use App\Models\PlanMes;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Genera el informe resumen del cumplimiento. Son dos documentos distintos:
 *
 * - Plan individual (Modelo No. 3): una hoja con el encabezado del mes y año,
 *   el cargo, el cuadro de valoración cualitativa y las firmas.
 * - Plan mensual (Modelo No. 2): la tabla por capítulos y grupos, con los
 *   conteos que llena el usuario para cada actividad.
 */
class ComplianceReportPdfExporter
{
    public function filename(PlanMes $plan): string
    {
        $tipo = $plan->esIndividual() ? 'plan-individual' : 'plan-mensual';
        $anio = $plan->anioReportado();
        $mes = str_pad((string) $plan->mes, 2, '0', STR_PAD_LEFT);

        return sprintf('informe-cumplimiento-%s-%d-%s.pdf', $tipo, $anio, $mes);
    }

    public function render(PlanMes $plan): string
    {
        $plan->loadMissing(['planTrabajo.usuario', 'planTrabajo.area', 'items', 'objetivos']);

        $esIndividual = $plan->esIndividual();

        $html = view($esIndividual ? 'pdf.informe-individual' : 'pdf.informe-mensual', [
            'plan' => $plan,
            'anio' => $plan->anioReportado(),
            'mes' => PlanMes::nombreMes($plan->mes),
            'tareas' => $plan->tareasPrincipales(),
            'informe' => $plan->informeMensual(),
            'totales' => $plan->totalesInformeMensual(),
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $esIndividual ? 'portrait' : 'landscape');
        $dompdf->addInfo('Title', 'Informe resumen del cumplimiento');
        $dompdf->addInfo('Creator', 'Sistema de Planificación');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            $canvas->get_width() / 2 - 30,
            $canvas->get_height() - 18,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            'Helvetica',
            7,
            [0.35, 0.35, 0.35],
        );

        return $dompdf->output();
    }
}
