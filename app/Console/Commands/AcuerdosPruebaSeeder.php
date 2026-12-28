<?php

namespace App\Console\Commands;

use App\Models\Acuerdo;
use App\Models\ConsejoDireccion;
use App\Models\PlanTema;
use App\Services\AcuerdoService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class AcuerdosPruebaSeeder extends Command
{
    protected $signature = 'acuerdos:prueba';
    protected $description = 'Llena la base de datos con acuerdos de prueba para probar visualmente';

    public function handle(AcuerdoService $service): int
    {
        // 1. Buscar un consejo existente (o crearlo si no hay)
        $consejo = ConsejoDireccion::first();

        if (!$consejo) {
            $this->error('No hay consejos de dirección en la base de datos. Crea uno primero.');
            return self::FAILURE;
        }

        $area = \App\Models\Area::first();
        $user = \App\Models\User::first();

        if (!$area || !$user) {
            $this->error('No hay áreas o usuarios en la base de datos.');
            return self::FAILURE;
        }

        $hoy = Carbon::now();

        // 2. Definir acuerdos de prueba
        $acuerdos = [
            [
                'descripcion' => 'Acuerdo VENCIDO: Revisar inventario de diciembre',
                'fecha_cumplimiento' => $hoy->copy()->subDays(10)->toDateString(),
                'estado' => 'pendiente',
            ],
            [
                'descripcion' => 'Acuerdo VENCIDO: Entregar informe de pérdidas',
                'fecha_cumplimiento' => $hoy->copy()->subDays(5)->toDateString(),
                'estado' => 'pendiente',
            ],
            [
                'descripcion' => 'Acuerdo VENCIDO: Actualizar plan de mantenimiento',
                'fecha_cumplimiento' => $hoy->copy()->subDays(3)->toDateString(),
                'estado' => 'en_proceso',
            ],
            [
                'descripcion' => 'Acuerdo POR VENCER: Revisar contratos con proveedores',
                'fecha_cumplimiento' => $hoy->copy()->addDays(2)->toDateString(),
                'estado' => 'pendiente',
            ],
            [
                'descripcion' => 'Acuerdo POR VENCER: Capacitar al personal de refinación',
                'fecha_cumplimiento' => $hoy->copy()->addDays(4)->toDateString(),
                'estado' => 'pendiente',
            ],
            [
                'descripcion' => 'Acuerdo POR VENCER: Actualizar la política de cuadros',
                'fecha_cumplimiento' => $hoy->copy()->addDays(7)->toDateString(),
                'estado' => 'en_proceso',
            ],
            [
                'descripcion' => 'Acuerdo VIGENTE: Análisis de resultados económicos',
                'fecha_cumplimiento' => $hoy->copy()->addDays(15)->toDateString(),
                'estado' => 'pendiente',
            ],
            [
                'descripcion' => 'Acuerdo VIGENTE: Revisar el plan de inversiones',
                'fecha_cumplimiento' => $hoy->copy()->addDays(30)->toDateString(),
                'estado' => 'pendiente',
            ],
            [
                'descripcion' => 'Acuerdo CUMPLIDO: Informe de gestión de calidad',
                'fecha_cumplimiento' => $hoy->copy()->subDays(20)->toDateString(),
                'estado' => 'cumplido',
            ],
            [
                'descripcion' => 'Acuerdo CUMPLIDO: Capacitación en seguridad informática',
                'fecha_cumplimiento' => $hoy->copy()->subDays(15)->toDateString(),
                'estado' => 'cumplido',
            ],
            [
                'descripcion' => 'Acuerdo CUMPLIDO: Revisión de la gestión ambiental',
                'fecha_cumplimiento' => $hoy->copy()->subDays(7)->toDateString(),
                'estado' => 'cumplido',
            ],
        ];

        $creados = 0;

        foreach ($acuerdos as $data) {
            // Crear el acuerdo
            $acuerdo = $service->crear([
                'descripcion' => $data['descripcion'],
                'area_id' => $area->id,
                'consejo_direccion_id' => $consejo->id,
                'responsable_id' => $user->id,
                'fecha_creacion' => $hoy->copy()->subDays(30)->toDateString(),
                'fecha_cumplimiento' => $data['fecha_cumplimiento'],
                'estado' => $data['estado'],
            ]);

            $creados++;
            $this->info("Creado: #{$acuerdo->numero} - {$acuerdo->descripcion}");
        }

        // 3. Crear chequeos para algunos acuerdos cumplidos
        $cumplidos = Acuerdo::where('estado', 'cumplido')->get();
        foreach ($cumplidos as $acuerdo) {
            $service->chequear($acuerdo, [
                'resultado' => 'cumplido',
                'observaciones' => 'Se cumplió en la fecha prevista.',
            ], $consejo);
            $this->info("Chequeo registrado para: #{$acuerdo->numero}");
        }

        // 4. Crear un acuerdo extendido
        $acuerdoExtendido = $service->crear([
            'descripcion' => 'Acuerdo EXTENDIDO: Revisar el presupuesto',
            'area_id' => $area->id,
            'consejo_direccion_id' => $consejo->id,
            'responsable_id' => $user->id,
            'fecha_creacion' => $hoy->copy()->subDays(40)->toDateString(),
            'fecha_cumplimiento' => $hoy->copy()->subDays(5)->toDateString(),
        ]);

        $service->chequear($acuerdoExtendido, [
            'resultado' => 'extendido',
            'nueva_fecha_cumplimiento' => $hoy->copy()->addDays(10)->toDateString(),
            'observaciones' => 'Se extendió por falta de presupuesto.',
        ], $consejo);

        $this->info("Acuerdo extendido: #{$acuerdoExtendido->numero}");

        $this->info("\n✅ Total de acuerdos creados: {$creados}");

        return self::SUCCESS;
    }
}