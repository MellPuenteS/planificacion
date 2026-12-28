<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Mapa de niveles jerárquicos por nombre de cargo
    |--------------------------------------------------------------------------
    |
    | Menor número = mayor jerarquía.
    | Si un cargo no está en esta lista, se le asigna NIVEL_DEFAULT.
    |
    */

    'niveles' => [
        'Director General'         => 1,
        'Directivo del Área'       => 2,
        'Directivo del Area'       => 2, // Variante sin tilde (por si acaso)
        'Especialista Principal'   => 3,
        'Especialista A'           => 4,
        'Especialista B'           => 5,
        'Especialista C'           => 5,
        'Obrero'                   => 6,
    ],

    /*
    | Nivel asignado a cargos desconocidos o usuarios sin cargo.
    */
    'nivel_default' => 99,

    /*
    | Nivel del Director General (el que manda sobre TODOS, incluso fuera de su área).
    */
    'nivel_director_general' => 1,

    /*
    | Si es true, la jerarquía por nivel solo aplica dentro de la MISMA área.
    | Si es false, un nivel menor manda sobre un nivel mayor sin importar el área.
    */
    'restringir_por_area' => true,
];