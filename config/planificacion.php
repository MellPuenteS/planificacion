<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Ventana de chequeo
    |--------------------------------------------------------------------------
    | Días antes de la fecha de cumplimiento para buscar el consejo ordinario
    | sugerido. Por defecto 7 días.
    */
    'ventana_chequeo_dias' => env('PLANIFICACION_VENTANA_CHEQUEO_DIAS', 7),

    /*
    |--------------------------------------------------------------------------
    | Regla de la preplanificación
    |--------------------------------------------------------------------------
    | true  -> genera solo el primer miércoles de cada mes (regla institucional)
    | false -> genera todos los miércoles del año
    */
    'preplanificacion_solo_primer_miercoles' => env('PLANIFICACION_SOLO_PRIMER_MIERCOLES', true),

    /*
    |--------------------------------------------------------------------------
    | Estados de un acuerdo
    |--------------------------------------------------------------------------
    */
    'estados' => [
        'pendiente',
        'en_proceso',
        'cumplido',
        'no_cumplido',
        'trasladado',
        'permanente',
    ],

    /*
    |--------------------------------------------------------------------------
    | Estados vivos (se chequean y se trasladan)
    |--------------------------------------------------------------------------
    */
    'estados_vivos' => [
        'pendiente',
        'en_proceso',
        'no_cumplido',
        'permanente',
    ],

    /*
    |--------------------------------------------------------------------------
    | Orígenes de un acuerdo
    |--------------------------------------------------------------------------
    */
    'origenes' => [
        'fijo',
        'consejo',
        'traslado',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tipos de un acuerdo
    |--------------------------------------------------------------------------
    */
    'tipos' => [
        'general',
        'permanente',
        'especifico',
    ],
];