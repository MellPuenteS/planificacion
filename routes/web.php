<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ComplianceReportPdfController;
use App\Http\Controllers\DocumentoPlanificacionFileController;
use App\Http\Controllers\PlanAnualGeneralPdfController;
use App\Http\Controllers\PlanMensualPdfController;
use App\Http\Controllers\Pdf\ConsejoDireccionPdfController;

// Rutas públicas (o con su propio middleware si lo requieren)
Route::get('/planes-anuales-generales/{plan}/pdf', PlanAnualGeneralPdfController::class)
    ->name('plan-anual-general.pdf');

Route::get('/documentos-planificacion/{documento}/archivo', DocumentoPlanificacionFileController::class)
    ->name('documento-planificacion.archivo');

Route::get('/planes-mensuales/{plan}/pdf', PlanMensualPdfController::class)
    ->name('plan-mensual.pdf');

Route::get('/planes-mensuales/{plan}/reporte/pdf', ComplianceReportPdfController::class)
    ->name('reporte-cumplimiento.pdf');

// ============================================================
// RUTAS PROTEGIDAS PARA EL CONSEJO DE DIRECCIÓN
// ============================================================
Route::middleware(['auth', 'role.admin_or_specialist'])->group(function () {
    
    // 1. Exportar Orden del Día (Individual, desde la vista del consejo)
    Route::get('/consejos-direccion/{record}/pdf-orden', [ConsejoDireccionPdfController::class, 'exportOrdenDelDia'])
        ->name('consejos.pdf.orden');
        
    // 2. Exportar Plan Temático Anual (Global, desde el listado)
    Route::get('/plan-tematico/pdf', [ConsejoDireccionPdfController::class, 'exportPlanTematico'])
        ->name('plan-tematico.pdf');
});