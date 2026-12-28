<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanTematicoSeeder extends Seeder
{
    public function run(): void
    {
        $temas = [
            // Puntos comunes
            ['titulo' => 'Chequeos de Acuerdos', 'ponente_cargo' => 'Esp Organización', 'es_comun' => true],
            ['titulo' => 'Información del director general', 'ponente_cargo' => 'Dtora General', 'es_comun' => true],
            ['titulo' => 'Aprobación de acuerdos del comité de Caja', 'ponente_cargo' => 'Esp Finanzas', 'es_comun' => true],
            ['titulo' => 'Aprobación de contratos', 'ponente_cargo' => 'Dtor Económico', 'es_comun' => true],
            
            // Enero
            ['titulo' => 'Marcha del Perfeccionamiento Empresarial.', 'ponente_cargo' => 'Esp Organización', 'es_comun' => false],
            ['titulo' => 'Planteamientos de la población. Cumplimiento DCH 0411', 'ponente_cargo' => 'Dtora General', 'es_comun' => false],
            ['titulo' => 'Cumplimiento de la estrategia de la Contratación y monto aprobado por contrato.', 'ponente_cargo' => 'Dtora ATM', 'es_comun' => false],
            ['titulo' => 'Análisis de la Disciplina y responsabilidad colateral, evaluación de tendencias.', 'ponente_cargo' => 'Dtor Cap. Humano', 'es_comun' => false],
            ['titulo' => 'Análisis de la Gestión Ambiental', 'ponente_cargo' => 'Dtor Técnico', 'es_comun' => false],
            ['titulo' => 'Análisis de las Pérdidas', 'ponente_cargo' => 'Dtor Comercial', 'es_comun' => false],
            ['titulo' => 'Análisis de los resultados económicos financieros', 'ponente_cargo' => 'Dtor Económico', 'es_comun' => false],
            ['titulo' => 'Análisis de los flujos de caja', 'ponente_cargo' => 'Dtor Económico', 'es_comun' => false],
            ['titulo' => 'Cumplimiento del Presupuesto de Gastos', 'ponente_cargo' => 'Dtor Económico', 'es_comun' => false],
            ['titulo' => 'Análisis del Informe Técnico', 'ponente_cargo' => 'Dtor Técnico', 'es_comun' => false],
            ['titulo' => 'Cumplimiento del Plan de Mantenimiento', 'ponente_cargo' => 'Dtor Mtto', 'es_comun' => false],
            ['titulo' => 'Informe de atención al cliente.', 'ponente_cargo' => 'Dtor Comercial', 'es_comun' => false],
            ['titulo' => 'Análisis del cumplimiento de la guardia obrera', 'ponente_cargo' => 'Dtor Seguridad y Protección', 'es_comun' => false],
            ['titulo' => 'Cumplimiento del Programa de Calidad y Sistema de Gestión de Calidad (SGC)', 'ponente_cargo' => 'Esp Principal Grupo de Gestión Empresarial', 'es_comun' => false],
            ['titulo' => 'Análisis de la Evaluación de Emserpet', 'ponente_cargo' => 'Dtora Capital Humano', 'es_comun' => false],
            ['titulo' => 'Operación Puerto Transporte', 'ponente_cargo' => 'Dtor MAP', 'es_comun' => false],
            ['titulo' => 'Análisis de la Seguridad Informática', 'ponente_cargo' => 'Dtor AIIC y Dtor Seguridad y Protección', 'es_comun' => false],
            ['titulo' => 'Análisis de las incidencias de las Hojas de Ruta', 'ponente_cargo' => 'Dtora ATM', 'es_comun' => false],
            ['titulo' => 'Cumplimiento del Plan de Mercadotecnia', 'ponente_cargo' => 'Dtor Comercial', 'es_comun' => false],
            ['titulo' => 'Cumplimiento de la Res. 60. Temas y casos a estudio.', 'ponente_cargo' => 'Esp Control Interno', 'es_comun' => false],
            ['titulo' => 'Análisis de las relaciones de familiaridad.', 'ponente_cargo' => 'Esp Cuadros', 'es_comun' => false],
            ['titulo' => 'Cumplimiento de los planes de capacitación y desarrollo', 'ponente_cargo' => 'Dtora Capital Humano', 'es_comun' => false],
        ];

        foreach ($temas as $tema) {
            DB::table('plan_tematicos')->insert([
                'titulo' => $tema['titulo'],
                'ponente_cargo' => $tema['ponente_cargo'],
                'es_comun' => $tema['es_comun'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}