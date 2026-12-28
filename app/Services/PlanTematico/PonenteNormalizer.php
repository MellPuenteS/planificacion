<?php

namespace App\Services\PlanTematico;

use App\Models\Chumano\Cargo;

class PonenteNormalizer
{
    private array $mapa = [
        'dtora general' => 'DIRECTORA GENERAL',
        'dtor general' => 'DIRECTORA GENERAL',
        'dtor. general' => 'DIRECTORA GENERAL',
        'dtora. general' => 'DIRECTORA GENERAL',

        'dtor economico' => 'DIRECTOR DE CONTABILIDAD Y FINANZAS',
        'dtor económico' => 'DIRECTOR DE CONTABILIDAD Y FINANZAS',
        'dtor. económico' => 'DIRECTOR DE CONTABILIDAD Y FINANZAS',
        'dtor ecom' => 'DIRECTOR DE CONTABILIDAD Y FINANZAS',
        'dtor. ecom' => 'DIRECTOR DE CONTABILIDAD Y FINANZAS',
        'dtor contable' => 'DIRECTOR DE CONTABILIDAD Y FINANZAS',
        'dtor. contable' => 'DIRECTOR DE CONTABILIDAD Y FINANZAS',

        'dtor tecnico' => 'DIRECTOR TÉCNICO',
        'dtora tecnico' => 'DIRECTOR TÉCNICO',
        'dtor técnico' => 'DIRECTOR TÉCNICO',

        'dtora capital humano' => 'DIRECTOR DE CAPITAL HUMANO',
        'dtora cap. humano' => 'DIRECTOR DE CAPITAL HUMANO',
        'dtora cap humano' => 'DIRECTOR DE CAPITAL HUMANO',
        'dtor cap. humano' => 'DIRECTOR DE CAPITAL HUMANO',
        'dtor cap humano' => 'DIRECTOR DE CAPITAL HUMANO',
        'dtor capital humano' => 'DIRECTOR DE CAPITAL HUMANO',

        'dtor seg. proteccion' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seg. protección' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seguridad y proteccion' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seguridad y protección' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seguridad y proteccion.' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seg y p' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seg. p' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seg. p.' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'director seguridad y proteccion' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'director seguridad y protección' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtora seguridad y proteccion' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtora seguridad y protección' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seguridad' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seg' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',
        'dtor seg.' => 'DIRECTOR DE SEGURIDAD Y PROTECCION',

        'dtor comercial' => 'DIRECTOR COMERCIALIZACION Y MERCADOTECNIA',
        'dtora comercial' => 'DIRECTOR COMERCIALIZACION Y MERCADOTECNIA',

        'dtor map' => 'DIRECTOR DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS',
        'dtora map' => 'DIRECTOR DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS',

        'dtor inversiones' => 'DIRECTOR DE INVERSIONES',

        'dtor aiic' => 'DIRECTOR DE AUTOMÁTICA, INSTRUMENTACIÓN, INFORMÁTICA Y COMUNICACIONES',

        'dtor refinacion' => 'DIRECTOR DE REFINACION',
        'dtor refinación' => 'DIRECTOR DE REFINACION',

        'dtor mtto' => 'DIRECTOR UEB SERVICIOS DE MANTENIMIENTO',
        'dtor de mtto' => 'DIRECTOR UEB SERVICIOS DE MANTENIMIENTO',
        'dtor. mtto' => 'DIRECTOR UEB SERVICIOS DE MANTENIMIENTO',
        'dtor mantenimiento' => 'DIRECTOR UEB SERVICIOS DE MANTENIMIENTO',

        'dtor fac auxiliares' => 'DIRECTOR DE PRODUCCIONES Y FACILIDADES AUXILIARES',
        'dtor p y fac auxiliares' => 'DIRECTOR DE PRODUCCIONES Y FACILIDADES AUXILIARES',

        'dtor atm' => 'DIRECTOR DE LOGISTICA Y ATM',
        'dtora atm' => 'DIRECTOR DE LOGISTICA Y ATM',

        'dtor ueb laboratorio' => 'DIRECTOR DE LABORATORIO',
        'dtora del laboratorio' => 'DIRECTOR DE LABORATORIO',

        'esp organizacion' => 'ESPECIALISTA"B" EN GESTION DE REC.HUMANOS',
        'esp organización' => 'ESPECIALISTA"B" EN GESTION DE REC.HUMANOS',
        'esp. organización' => 'ESPECIALISTA"B" EN GESTION DE REC.HUMANOS',

        'esp finanzas' => 'ESPECIALISTA B GESTIÓN ECONÓMICA',
        'esp. finanzas' => 'ESPECIALISTA B GESTIÓN ECONÓMICA',

        'esp control interno' => 'AUDITOR PRINCIPAL',
        'esp. control interno' => 'AUDITOR PRINCIPAL',
        'control interno' => 'AUDITOR PRINCIPAL',
        'esp c. interno' => 'AUDITOR PRINCIPAL',
        'esp c interno' => 'AUDITOR PRINCIPAL',

        'esp cuadros' => 'ESPECIALISTA EN CUADROS',
        'esp de cuadros' => 'ESPECIALISTA EN CUADROS',
        'esp. cuadros' => 'ESPECIALISTA EN CUADROS',

        'esp comunicacion' => 'ESPECIALISTA A EN COMUNICACIÓN',
        'esp comunicación' => 'ESPECIALISTA A EN COMUNICACIÓN',
        'esp. comunicación' => 'ESPECIALISTA A EN COMUNICACIÓN',

        'esp seg salud' => 'ESPECIALISTA "B" EN SEGURIDAD Y SALUD EN EL TRABAJO',

        'ep contabilidad' => 'CONTADOR ¨B¨ (ESP.PCPAL)',
        'ep. contabilidad' => 'CONTADOR ¨B¨ (ESP.PCPAL)',

        'esp principal de produccion' => 'TECNOLOGO "A" DE PROCESOS INDUSTRIALES (ESP. PCPAL)',
        'esp principal de producción' => 'TECNOLOGO "A" DE PROCESOS INDUSTRIALES (ESP. PCPAL)',

        'esp principal grupo de gestion empresarial' => 'ESPECIALISTA ¨B¨ EN GESTION DOCUMENTAL',
        'esp principal grupo de gestión empresarial' => 'ESPECIALISTA ¨B¨ EN GESTION DOCUMENTAL',
        'esp principal grupo de gestión rial' => 'ESPECIALISTA ¨B¨ EN GESTION DOCUMENTAL',

        'asesor jdco' => 'ASESOR "B" JURÍDICO',
        'asesor juridico' => 'ASESOR "B" JURÍDICO',
        'asesor jurídico' => 'ASESOR "B" JURÍDICO',

        // Combinaciones de ponentes múltiples (arrays)
        'dtor contable y esp principal de produccion' => 'DIRECTOR DE CONTABILIDAD Y FINANZAS',
        'dtor economico y esp principal de produccion' => 'DIRECTOR DE CONTABILIDAD Y FINANZAS',
        'dtor contable, dtor map y dtor seg y proteccion' => [
            'DIRECTOR DE CONTABILIDAD Y FINANZAS',
            'DIRECTOR DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS',
            'DIRECTOR DE SEGURIDAD Y PROTECCION',
        ],
        'dtor aiic y dtor seguridad y proteccion' => [
            'DIRECTOR DE AUTOMÁTICA, INSTRUMENTACIÓN, INFORMÁTICA Y COMUNICACIONES',
            'DIRECTOR DE SEGURIDAD Y PROTECCION',
        ],
        'dtor aiic y dtor seg. proteccion' => [
            'DIRECTOR DE AUTOMÁTICA, INSTRUMENTACIÓN, INFORMÁTICA Y COMUNICACIONES',
            'DIRECTOR DE SEGURIDAD Y PROTECCION',
        ],
        'dtor aiic y dtor seg. p' => [
            'DIRECTOR DE AUTOMÁTICA, INSTRUMENTACIÓN, INFORMÁTICA Y COMUNICACIONES',
            'DIRECTOR DE SEGURIDAD Y PROTECCION',
        ],
        'dtor aiic y seguridad y proteccion' => [
            'DIRECTOR DE AUTOMÁTICA, INSTRUMENTACIÓN, INFORMÁTICA Y COMUNICACIONES',
            'DIRECTOR DE SEGURIDAD Y PROTECCION',
        ],
        'dtor aiic y seg. proteccion' => [
            'DIRECTOR DE AUTOMÁTICA, INSTRUMENTACIÓN, INFORMÁTICA Y COMUNICACIONES',
            'DIRECTOR DE SEGURIDAD Y PROTECCION',
        ],
        'dtora atm y dtor seguridad y proteccion' => [
            'DIRECTOR DE LOGISTICA Y ATM',
            'DIRECTOR DE SEGURIDAD Y PROTECCION',
        ],
        'dtora atm y dtor seg. proteccion' => [
            'DIRECTOR DE LOGISTICA Y ATM',
            'DIRECTOR DE SEGURIDAD Y PROTECCION',
        ],
        'dtora atm y dtor seg. p' => [
            'DIRECTOR DE LOGISTICA Y ATM',
            'DIRECTOR DE SEGURIDAD Y PROTECCION',
        ],

        // Textos libres mapeados
        'quejas y denuncias.' => 'DIRECTOR DE CAPITAL HUMANO',
        'quejas y denuncias' => 'DIRECTOR DE CAPITAL HUMANO',
        'sistema de gestión de calidad (sgc) informe del i semestre 2026.' => 'ESPECIALISTA ¨B¨ EN GESTION DOCUMENTAL',
        'sistema de gestión de calidad (sgc) informe del i semestre 2026' => 'ESPECIALISTA ¨B¨ EN GESTION DOCUMENTAL',
        'sistema de gestión de calidad (sgc)' => 'ESPECIALISTA ¨B¨ EN GESTION DOCUMENTAL',
    ];

    public function resolverMultiple(string $ponenteDoc): array
    {
        $textoLimpio = trim(preg_replace('/\s+/', ' ', $ponenteDoc));
        $claveCompleta = mb_strtolower($textoLimpio, 'UTF-8');

        // 1. Intentar frase completa primero
        if (isset($this->mapa[$claveCompleta])) {
            $valor = $this->mapa[$claveCompleta];
            $nombres = is_array($valor) ? $valor : [$valor];

            $res = [];
            foreach ($nombres as $nombre) {
                $cargo = Cargo::where('name', $nombre)->first();
                $res[] = [
                    'cargo_id' => $cargo?->id,
                    'nombre' => $nombre,
                    'texto_original' => $textoLimpio,
                ];
            }
            return $res;
        }

        // 2. Partir por " y " / ","
        $partes = preg_split('/\s+y\s+|,/', $textoLimpio);
        $resultados = [];

        foreach ($partes as $parte) {
            $parte = trim($parte);
            if ($parte === '') continue;

            $clave = mb_strtolower($parte, 'UTF-8');
            $valor = $this->mapa[$clave] ?? null;
            $nombres = $valor === null ? [] : (is_array($valor) ? $valor : [$valor]);

            if (empty($nombres)) {
                $cargo = Cargo::whereRaw('LOWER(name) = ?', [$clave])->first();
                $resultados[] = [
                    'cargo_id' => $cargo?->id,
                    'nombre' => $cargo?->name,
                    'texto_original' => $parte,
                ];
            } else {
                foreach ($nombres as $nombre) {
                    $cargo = Cargo::where('name', $nombre)->first();
                    $resultados[] = [
                        'cargo_id' => $cargo?->id,
                        'nombre' => $nombre,
                        'texto_original' => $parte,
                    ];
                }
            }
        }

        if (empty($resultados)) {
            return [['cargo_id' => null, 'nombre' => null, 'texto_original' => $ponenteDoc]];
        }

        return $resultados;
    }

    public function resolver(string $ponenteDoc): array
    {
        $multiples = $this->resolverMultiple($ponenteDoc);
        $primero = $multiples[0] ?? ['cargo_id' => null, 'nombre' => null];
        return [$primero['cargo_id'], $primero['nombre']];
    }

    public function resolverTodos(string $ponenteDoc): array
    {
        return $this->resolverMultiple($ponenteDoc);
    }
}