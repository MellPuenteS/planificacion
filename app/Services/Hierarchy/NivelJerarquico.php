<?php

namespace App\Services\Hierarchy;

enum NivelJerarquico: int
{
    case DIRECTOR_GENERAL       = 1;
    case DIRECTIVO_AREA         = 2;
    case ESPECIALISTA_PRINCIPAL = 3;
    case ESPECIALISTA_A         = 4;
    case ESPECIALISTA_B         = 5;
    case ESPECIALISTA_C         = 6;
    case OBRERO                 = 7;
    case DESCONOCIDO            = 99;

    public function peso(): int
    {
        return match ($this) {
            self::ESPECIALISTA_C => self::ESPECIALISTA_B->value,
            self::OBRERO         => 6,
            default              => $this->value,
        };
    }

    /**
     * Normaliza un nombre de cargo para comparaciones robustas:
     * - Todo a mayúsculas
     * - Sin tildes
     * - Sin comillas (de cualquier tipo)
     * - Sin espacios extra
     */
    public static function normalizar(?string $nombreCargo): string
    {
        if (! $nombreCargo) {
            return '';
        }

        $cargo = mb_strtoupper(trim($nombreCargo));

        // Quitar tildes
        $cargo = str_replace(
            ['Á', 'É', 'Í', 'Ó', 'Ú', 'À', 'È', 'Ì', 'Ò', 'Ù', 'Ä', 'Ë', 'Ï', 'Ö', 'Ü', 'Ñ'],
            ['A', 'E', 'I', 'O', 'U', 'A', 'E', 'I', 'O', 'U', 'A', 'E', 'I', 'O', 'U', 'N'],
            $cargo
        );

        // Quitar comillas de todo tipo
        $cargo = str_replace(['"', "'", '“', '”', '‘', '’', '¨'], '', $cargo);

        // Reducir múltiples espacios a uno solo
        $cargo = preg_replace('/\s+/', ' ', $cargo);

        return $cargo;
    }

    /**
     * Devuelve el nivel a partir del nombre del cargo.
     * Es tolerante a mayúsculas, tildes, comillas y género (Director/Directora).
     */
    public static function desdeCargo(?string $nombreCargo): self
    {
        if (! $nombreCargo) {
            return self::DESCONOCIDO;
        }

        $cargo = self::normalizar($nombreCargo);

        if ($cargo === '') {
            return self::DESCONOCIDO;
        }

        // 1. Director/a General (Nivel 1)
        if (str_contains($cargo, 'DIRECTOR GENERAL') || str_contains($cargo, 'DIRECTORA GENERAL')) {
            return self::DIRECTOR_GENERAL;
        }

        // 2. Directivo/a de Área (Nivel 2) - También incluye "Director" o "Directora"
        //    de un área específica (Director de Capital Humano, Director Técnico, etc.)
        if (str_contains($cargo, 'DIRECTIVO') || str_contains($cargo, 'DIRECTIVA')) {
            return self::DIRECTIVO_AREA;
        }
        if (preg_match('/\bDIRECTOR(A)?\b/', $cargo)) {
            return self::DIRECTIVO_AREA;
        }

        // 3. Especialista Principal (Nivel 3)
        if (str_contains($cargo, 'ESPECIALISTA PRINCIPAL')) {
            return self::ESPECIALISTA_PRINCIPAL;
        }

        // 4. Especialista A (Nivel 4)
        if (preg_match('/\bESPECIALISTA\s+[A]\b/', $cargo) || str_contains($cargo, 'ESPECIALISTA A ')) {
            return self::ESPECIALISTA_A;
        }

        // 5. Especialista B (Nivel 5)
        if (preg_match('/\bESPECIALISTA\s+[B]\b/', $cargo) || str_contains($cargo, 'ESPECIALISTA B ')) {
            return self::ESPECIALISTA_B;
        }

        // 6. Especialista C (Nivel 6)
        if (preg_match('/\bESPECIALISTA\s+[C]\b/', $cargo) || str_contains($cargo, 'ESPECIALISTA C ')) {
            return self::ESPECIALISTA_C;
        }

        // 7. Jefe/a de Taller, Jefe/a de Área (Nivel 5)
        if (preg_match('/\bJEFE(A)?\b/', $cargo) || str_contains($cargo, 'JEFE DE')) {
            return self::ESPECIALISTA_B;
        }

        // 8. Obrero (Nivel 7)
        if (str_contains($cargo, 'OBRERO')) {
            return self::OBRERO;
        }

        // 9. Cargos técnicos y operativos (Nivel 6 o 7) - Se dejan como DESCONOCIDO
        //    para que no se les notifique de los Consejos.
        return self::DESCONOCIDO;
    }

    public function esMayorQue(self $otro): bool
    {
        return $this->peso() < $otro->peso();
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::DIRECTOR_GENERAL       => 'Director General',
            self::DIRECTIVO_AREA         => 'Directivo del Área',
            self::ESPECIALISTA_PRINCIPAL => 'Especialista Principal',
            self::ESPECIALISTA_A         => 'Especialista A',
            self::ESPECIALISTA_B         => 'Especialista B',
            self::ESPECIALISTA_C         => 'Especialista C',
            self::OBRERO                 => 'Obrero',
            self::DESCONOCIDO            => 'Sin nivel',
        };
    }
}