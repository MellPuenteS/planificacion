<?php

namespace App\Http\Controllers;

use App\Models\PlanTrabajo;
use App\Services\AnnualGeneralPlanPdfExporter;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlanAnualGeneralPdfController extends Controller
{
    public function __invoke(PlanTrabajo $plan, AnnualGeneralPlanPdfExporter $exporter): StreamedResponse|RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->route('filament.admin.auth.login');
        }

        abort_unless($plan->tipo === PlanTrabajo::TIPO_GENERAL, 404);

        $user = auth()->user();

        abort_unless(
            $user?->hasRole('administrador') && $user->can('view_any_plan_trabajo'),
            403,
        );

        return response()->streamDownload(
            fn () => print $exporter->render($plan),
            $exporter->filename($plan),
            ['Content-Type' => 'application/pdf'],
        );
    }
}
