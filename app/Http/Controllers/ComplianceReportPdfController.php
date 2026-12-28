<?php

namespace App\Http\Controllers;

use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Models\PlanMes;
use App\Services\ComplianceReportPdfExporter;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComplianceReportPdfController extends Controller
{
    public function __invoke(PlanMes $plan, ComplianceReportPdfExporter $exporter): StreamedResponse|RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->route('filament.admin.auth.login');
        }

        abort_unless(auth()->user()?->can('view_any_plan_trabajo'), 403);
        abort_unless(PlanMensualResource::canView($plan), 403);

        return response()->streamDownload(
            fn () => print $exporter->render($plan),
            $exporter->filename($plan),
            ['Content-Type' => 'application/pdf'],
        );
    }
}
