<?php

namespace App\Enums;

enum NivelEscolarEnum: string
{
    case NivelSuperior = 'NS';
    case TecnicoMedio = 'NMS';
    case NovenoGrado = 'NM';

    public const NIVEL_SUPERIOR = self::NivelSuperior;

    public const TECNICO_MEDIO = self::TecnicoMedio;

    public const NOVENO_GRADO = self::NovenoGrado;
}
