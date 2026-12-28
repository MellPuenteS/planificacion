<?php

namespace App\Enums;

enum CategoriaOcupacionalEnum: string
{
    case Direccion = 'DI';
    case DireccionEjecutiva = 'DE';
    case Tecnico = 'T';
    case Operario = 'O';
    case Servicios = 'S';

    public const DI = self::Direccion;

    public const DE = self::DireccionEjecutiva;

    public const T = self::Tecnico;

    public const O = self::Operario;

    public const S = self::Servicios;
}
