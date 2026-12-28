<?php

namespace App\Http\Controllers\Pdf;

use App\Http\Controllers\Controller;
use App\Models\ConsejoDireccion;
use App\Models\PlanTema;
use App\Models\PlantillaConsejoPunto;
use App\Models\PlantillaConsejoAcuerdo;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ConsejoDireccionPdfController extends Controller
{
    // ============================================================
    // 1. EXPORTAR ORDEN DEL DÍA (Individual)
    // ============================================================
    public function exportOrdenDelDia(ConsejoDireccion $record)
    {
        abort_unless(
            auth()->user()?->puedeExportarOrdenDelDia(),
            403,
            'No tienes permiso para exportar este documento.'
        );

        $record->load(['planTemas.area', 'planTemas.cargo', 'acuerdos.responsable']);

        // --- TEMAS ---
        $temasFijos = PlantillaConsejoPunto::activos()
            ->paraArea($record->area_id)
            ->get()
            ->map(function ($p) {
                return (object) [
                    'titulo' => $p->titulo,
                    'cargo' => (object) ['name' => $p->ponente_cargo],
                ];
            });

        $temasManuales = $record->planTemas()->orderBy('orden')->get()->map(function ($t) {
            return (object) [
                'titulo' => $t->titulo,
                'cargo' => $t->cargo ?? (object) ['name' => $t->area?->name ?? 'N/A'],
            ];
        });

        $todosLosTemas = $temasFijos->concat($temasManuales);

        // --- ACUERDOS ---
        $acuerdosPermanentes = PlantillaConsejoAcuerdo::activos()
            ->paraArea($record->area_id)
            ->get()
            ->map(function ($a) {
                return (object) [
                    'descripcion' => $a->descripcion,
                    'responsable' => (object) ['name' => $a->responsable_cargo],
                ];
            });

        $acuerdosPendientes = $record->acuerdos->map(function ($a) {
            return (object) [
                'descripcion' => $a->descripcion,
                'responsable' => $a->responsable ?? (object) ['name' => 'N/A'],
            ];
        });

        $data = [
            'consejo' => $record,
            'fecha' => $record->fecha_hora->format('d/m/Y'),
            'hora' => $record->fecha_hora->format('g:i A'),
            'temas' => $todosLosTemas,
            'acuerdosPermanentes' => $acuerdosPermanentes,
            'acuerdosPendientes' => $acuerdosPendientes,
            'logo_path' => public_path('images/logo-cupet.png'),
        ];

        $pdf = Pdf::loadView('pdf.orden-del-dia', $data)->setPaper('letter', 'portrait');
        return $pdf->download('Orden_Del_Dia_' . $record->fecha_hora->format('Y-m-d') . '.pdf');
    }

    public function exportPlanTematico(Request $request)
{
    abort_unless(
        auth()->user()?->puedeExportarOrdenDelDia(),
        403,
        'No tienes permiso para exportar el plan temático.'
    );

    $anio = $request->query('anio', Carbon::now()->year);
    
    // 🔑 1. Instanciamos el normalizador
    $normalizer = new \App\Services\PlanTematico\PonenteNormalizer();

    // 2. Puntos Comunes (Normalizados)
    $puntosComunes = PlantillaConsejoPunto::activos()
        ->orderBy('orden')
        ->get()
        ->map(function ($punto) use ($normalizer) {
            [$cargoId, $nombreNormalizado] = $normalizer->resolver($punto->ponente_cargo);
            if ($nombreNormalizado) {
                $punto->ponente_cargo = $nombreNormalizado;
            }
            return $punto;
        });

    // 3. Consejos agrupados por mes y fecha
    $consejos = ConsejoDireccion::whereYear('fecha_hora', $anio)
        ->with(['planTemas.area', 'planTemas.cargo'])
        ->orderBy('fecha_hora')
        ->get()
        ->groupBy(function($consejo) {
            return ucfirst($consejo->fecha_hora->locale('es')->translatedFormat('F'));
        });

    $data = [
        'anio' => $anio,
        'puntosComunes' => $puntosComunes,
        'consejosPorMes' => $consejos,
        'normalizer' => $normalizer, // 🔑 4. ¡ESTA LÍNEA FALTA EN TU CONTROLADOR!
        'logo_path' => public_path('images/logo-cupet.png'),
    ];

    $pdf = Pdf::loadView('pdf.plan-tematico', $data)->setPaper('letter', 'portrait');
    return $pdf->download('Plan de Temas CD ' . $anio . ' Consejo de Dirección.pdf');
}
}