<?php

namespace Database\Seeders;

use App\Enums\CategoriaOcupacionalEnum;
use App\Enums\NivelEscolarEnum;
use App\Models\Chumano\AreaCargo;
use App\Models\Chumano\Cargo;
use App\Models\Chumano\EscalaSalarial;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Plantilla de cargos (Modificación 182): relaciona cada área con sus cargos, la cantidad
 * de plazas aprobadas, la categoría ocupacional, el nivel de preparación exigido y el grupo
 * de la escala salarial del cargo.
 *
 * Equivalencias del nivel de preparación de la plantilla: NS → Nivel Superior,
 * NMS (Nivel Medio Superior) → Técnico Medio, NM (Nivel Medio) → 9no grado; vacío → sin nivel.
 *
 * Es idempotente: actualiza la fila existente de cada par área/cargo en lugar de duplicarla.
 * Los cargos que no existan se crean por nombre. Requiere EscalaSalarialSeeder.
 */
class AreaCargoSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<string, list<array{0: string, 1: CategoriaOcupacionalEnum, 2: int, 3: ?NivelEscolarEnum, 4: string}>> $plantilla */
        $plantilla = [
            // Dirección general
            '01kcmfah7afmt056d4twjmc8c3' => [
                ['DIRECTORA GENERAL', CategoriaOcupacionalEnum::DI, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXV'],
                ['ASESOR "B" JURÍDICO', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA EN CUADROS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['AUDITOR PRINCIPAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVII'],
                ['ESPECIALISTA ¨B¨ EN GESTION DOCUMENTAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['CHOFER "C"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // Dirección general / Grupo de Gestión Empresarial
            '01kcmfhjwehc78erek08qarw0s' => [
                ['ESPECIALISTA ¨B¨ EN GESTION DOCUMENTAL (E.P)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA ¨B¨ EN GESTION DOCUMENTAL', CategoriaOcupacionalEnum::T, 4, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA A EN COMUNICACIÓN', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // Dirección inversiones
            '01kcmfarpvqkyhh2mxvhkn2jzz' => [
                ['DIRECTOR DE INVERSIONES', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIII'],
                ['ESPECIALISTA B GESTIÓN ECONÓMICA', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['CHOFER "D"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // Dirección inversiones / Grupo Preparación de Inversiones
            '01kcmfjwdh2fajkq6q3a8g225t' => [
                ['ESPECIALISTA B EN INVERSIONES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA B EN INVERSIONES', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // Dirección inversiones / Grupo Reparaciones Capitales
            '01kcmfm2zr8zfe35v2w54h3qgq' => [
                ['ESPECIALISTA B EN INVERSIONES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA B EN INVERSIONES', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // Dirección inversiones / Grupo Control de Inversiones
            '01kcmfmd82qzgt5zv7r29z1ryp' => [
                ['ESPECIALISTA B EN INVERSIONES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA B EN INVERSIONES', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // Dirección Contabilidad y Finanzas
            '01kcmfbfpxes41qqds0y55h2fr' => [
                ['DIRECTOR DE CONTABILIDAD Y FINANZAS', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIV'],
                ['SISTEMATIZADOR B', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['CHOFER "D"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // Dirección Contabilidad y Finanzas / Grupo de Contabilidad
            '01kcmfn874c3b6wgahz9kwyfa4' => [
                ['CONTADOR "B" (ESP.PCPAL)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['CONTADOR "B"', CategoriaOcupacionalEnum::T, 6, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['CONTADOR ¨D¨', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // Dirección Contabilidad y Finanzas / Grupo de Finanzas
            '01kcmfnjz26b6cfqw8d4tgaxt7' => [
                ['ESPECIALISTA B GESTIÓN ECONÓMICA (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA B GESTIÓN ECONÓMICA', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO "A" EN GESTION ECONOMICA', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // Dirección Contabilidad y Finanzas / Grupo de Planificación
            '01kcmfnw05h9dg3773m6g0gnyd' => [
                ['ESPECIALISTA B GESTIÓN ECONÓMICA (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA B GESTIÓN ECONÓMICA', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // Dirección Capital Humano
            '01kcmfbps4naq9fk50vgh1k336' => [
                ['DIRECTOR DE CAPITAL HUMANO', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIII'],
            ],
            // Dirección Capital Humano / Grupo Dotación, Selección y Contratación
            '01kcp8xsebpg8hzkmy83e9nvjf' => [
                ['ESPECIALISTA "B" EN GESTION DE REC.HUMANOS (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "B" EN GESTION DE REC.HUMANOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "C" EN GESTION DE REC.HUMANOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XV'],
                ['TECNICO "A" EN GESTION DE REC.HUMANOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // Dirección Capital Humano / Grupo Planificación de Gestión
            '01kcp8wtze56dgmhhskn3v7rpx' => [
                ['ESPECIALISTA "B" EN GESTION DE REC.HUMANOS (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "B" EN GESTION DE REC.HUMANOS', CategoriaOcupacionalEnum::T, 4, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // Dirección Capital Humano / Grupo Servicios al Personal
            '01kcp8y7tazfq03bh2m11fdcwn' => [
                ['ESPECIALISTA "B" EN GESTION DE REC.HUMANOS (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVIII'],
                ['ESPECIALISTA "C" EN GESTION DE REC.HUMANOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XV'],
                ['TECNICO "A" EN GESTION DE REC.HUMANOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // Dirección Capital Humano / Grupo Nómina
            '01kcp8yjnpqjera4kn13zgyq9z' => [
                ['ESPECIALISTA "C" EN GESTION DE REC.HUMANOS (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "C" EN GESTION DE REC.HUMANOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XV'],
                ['TECNICO "A" EN GESTION DE REC.HUMANOS', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // Dirección Técnica
            '01kcmfbwpjsgfa6cy1qb9ty092' => [
                ['DIRECTOR TÉCNICO', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIV'],
            ],
            // Dirección Técnica / Grupo COntrol de la Producción y Despacho
            '01kcp9613j4bk6ye5nnh7rqmx6' => [
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XX'],
                ['JEFE DE TURNO GENERAL', CategoriaOcupacionalEnum::T, 4, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVII'],
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 7, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNOLOGO DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 4, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['TECNICO EN PRODUCCION', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['CHOFER "C"', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // Dirección Técnica / Grupo Tecnología
            '01kcp96b6mnzyh2xvd3vnvjj4t' => [
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 6, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // Dirección Técnica / Grupo Metrología y Control de la Calidad
            '01kcp96xpxe689rqgmr1215qj0' => [
                ['ESPECIALISTA "B" GESTION DE LA CALIDAD (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "B" GESTION DE LA CALIDAD', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "B" EN METROLOGIA', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "C" GESTION DE LA CALIDAD', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XV'],
            ],
            // Dirección Técnica / Grupo Seguridad y Salud
            '01kcp97aye6at5n9hcp6647b2r' => [
                ['ESPECIALISTA "B" EN SEGURIDAD Y SALUD DEL TRABAJO (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "B" EN SEGURIDAD Y SALUD DEL TRABAJO', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO EN SEGURIDAD Y SALUD DEL TRABAJO', CategoriaOcupacionalEnum::T, 6, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['CHOFER "C"', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // Dirección de Seguridad y Protección
            '01kcmfc5ardc8mt67tzgxyy71w' => [
                ['DIRECTOR DE SEGURIDAD Y PROTECCION', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIII'],
                ['ESPECIALISTA "B" EN TECNICA DE LA INFORMACION EN SOPORTES INFORMATICOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // Dirección de Seguridad y Protección / Grupo Técnico de Seguridad
            '01kcp97wt6hs2y5pffgtc6zf4q' => [
                ['ESPECIALISTA "B" EN SEGURIDAD Y PROTECCION (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "B" EN SEGURIDAD Y PROTECCION', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO DE SEGURIDAD Y PROTECCION', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // Dirección de Seguridad y Protección / Grupo de Protección
            '01kcp98d8g3j8x27qmffj2zn2g' => [
                ['ESPECIALISTA "B" EN SEGURIDAD Y PROTECCION (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVIII'],
                ['ESPECIALISTA "B" EN SEGURIDAD Y PROTECCION', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO DE SEGURIDAD Y PROTECCION', CategoriaOcupacionalEnum::T, 12, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // UEB de Automática, Instrumentación, Informática y Comunicaciones
            '01kcmfcgsvqd6w3x8wjnnhd6cn' => [
                ['DIRECTOR DE AUTOMÁTICA, INSTRUMENTACIÓN, INFORMÁTICA Y COMUNICACIONES', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIII'],
            ],
            // UEB de Automática, Instrumentación, Informática y Comunicaciones / Grupo Automática
            '01kcp9k1pv223g27m6sn7wn1e7' => [
                ['ESPECIALISTA "A" EN AUTOMATIZACION (ESP. PRINC)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN AUTOMATIZACION', CategoriaOcupacionalEnum::T, 5, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // UEB de Automática, Instrumentación, Informática y Comunicaciones / Grupo Informática y Comunicaciones
            '01kcp9kfv3vy2yzky367zyjjvr' => [
                ['ESPECIALISTA "B" EN CIENCIAS INFORMATICAS (ESP. PRINC)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" DE COMUNICACIONES Y TELECONTROL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "B" EN CIENCIAS INFORMATICAS', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "C" EN CIENCIAS INFORMATICAS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XV'],
                ['TECNICO DE COMUNICACIONES Y TELECONTROL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['MECÁNICO B DE EQUIPOS ELECTRÓNICOS Y TELECOMUNICACIONES', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
            ],
            // UEB de Automática, Instrumentación, Informática y Comunicaciones / Taller de Instrumentos
            '01kcp9vah2s6dtdrcjqb14yjy1' => [
                ['JEFE DE TALLER DE INSTRUMENTOS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVIII'],
            ],
            // UEB de Automática, Instrumentación, Informática y Comunicaciones / Taller de Instrumentos / Grupo Técnico de Instrumentos
            '01kcpa4ht52t664e500x1gpx7t' => [
                ['ESPECIALISTA "B" EN AUTOMATIZACION (ESP. PRINC)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVII'],
                ['ESPECIALISTA "B" EN AUTOMATIZACION', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XV'],
                ['TECNICO EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
            ],
            // UEB de Automática, Instrumentación, Informática y Comunicaciones / Taller de Instrumentos / Brigada de instrumentos de combinada 1 y asfalto
            '01kcpa5md77t3jmqx6z6fkegw4' => [
                ['MEC. ELECT. MONT. "A" EQUIPOS DE MEDIC. Y CONTROL (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['MEC. ELECT. MONT. "A" EQUIPOS DE MEDIC. Y CONTROL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['MEC. ELECT. MONT. "B" EQUIPOS DE MEDIC. Y CONTROL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
            ],
            // UEB de Automática, Instrumentación, Informática y Comunicaciones / Taller de Instrumentos / Brigada de instrumentos de combinada 2
            '01kcpa67fp643f0fk4y6nyebvp' => [
                ['MEC. ELECT. MONT. "A" EQUIPOS DE MEDIC. Y CONTROL (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['MEC. ELECT. MONT. "A" EQUIPOS DE MEDIC. Y CONTROL', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['MEC. ELECT. MONT. "B" EQUIPOS DE MEDIC. Y CONTROL', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 1, null, 'III'],
            ],
            // UEB de Automática, Instrumentación, Informática y Comunicaciones / Taller de Instrumentos / Brigada de instrumentos de MAP
            '01kcpa6q1mmzayjdpsk2asvecz' => [
                ['MEC. ELECT. MONT. "A" EQUIPOS DE MEDIC. Y CONTROL (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['MEC. ELECT. MONT. "A" EQUIPOS DE MEDIC. Y CONTROL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['MEC. ELECT. MONT. "B" EQUIPOS DE MEDIC. Y CONTROL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
            ],
            // UEB de Automática, Instrumentación, Informática y Comunicaciones / Taller de Instrumentos / Brigada de instrumentos de Facilidades Auxiliares
            '01kcpa7n4cz12zgp6a70m5942k' => [
                ['MEC. ELECT. MONT. "A" EQUIPOS DE MEDIC. Y CONTROL (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['MEC. ELECT. MONT. "A" EQUIPOS DE MEDIC. Y CONTROL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['MEC. ELECT. MONT. "B" EQUIPOS DE MEDIC. Y CONTROL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
            ],
            // UEB Refinación
            '01kcmfcrweds2xgxmzqym43q87' => [
                ['DIRECTOR DE REFINACION', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIV'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO DE EQUIPOS E INSTALACIONES INDUSTRIALES', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['CHOFER "C"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Refinación / Grupo de control de procesos de refinación
            '01kcpaengmc0rcs85x3d0ztcs8' => [
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 4, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // UEB Refinación / Brigada A de Refinación
            '01kcpaf328gycm338ffrtrc5qh' => [
                ['OPERADOR DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['OPERADOR "A" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['OPERADOR "B" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "C" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 8, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['OPERADOR "D" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Refinación / Brigada B de Refinación
            '01kcpafamxf5zwtasb1arw41km' => [
                ['OPERADOR DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['OPERADOR "A" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['OPERADOR "B" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "C" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 8, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['OPERADOR "D" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Refinación / Brigada C de Refinación
            '01kcpafmdbez6bc2pb9yq2xpcp' => [
                ['OPERADOR DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['OPERADOR "A" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['OPERADOR "B" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "C" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 8, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['OPERADOR "D" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Refinación / Brigada D de Refinación
            '01kcpafyftw612whh01q9f4wch' => [
                ['OPERADOR DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['OPERADOR "A" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['OPERADOR "B" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "C" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 8, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['OPERADOR "D" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Movimiento y Almacenaje de Productos
            '01kcmfd54qgjemdy9e71yzz6s6' => [
                ['DIRECTOR DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIII'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO DE EQUIPOS E INSTALACIONES INDUSTRIALES', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['CHOFER "C"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Movimiento y Almacenaje de Productos / Grupo control de procesos de Tanques
            '01kcpakvq35w3bab1njmd18h28' => [
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNOLOGO DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
            ],
            // UEB Movimiento y Almacenaje de Productos / Grupo control de procesos de Cargaderos y muelle
            '01kcpam9dmzvep1gvyzm16agjf' => [
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // UEB Movimiento y Almacenaje de Productos / Brigada de Saneamiento Ambiental
            '01kcpas0yj1qepy8vmr59bnnsg' => [
                ['OPERADOR DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS (J BRIG)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "C" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 6, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['OPERADOR "D" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'V'],
                ['OPERADOR DE TRACTOR SOBRE NEUMATICO CON ADITAMENTO', CategoriaOcupacionalEnum::O, 1, null, 'V'],
            ],
            // UEB Movimiento y Almacenaje de Productos / Brigada A de MAP
            '01kcpamk52017c6y5z7c5w0kzg' => [
                ['OPERADOR DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS (J BRIG)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIII'],
                ['OPERADOR "A" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "B" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 7, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['OPERADOR "C" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 6, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['OPERADOR "D" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // UEB Movimiento y Almacenaje de Productos / Brigada B de MAP
            '01kcpang1wznzjk5r8hza1n42k' => [
                ['OPERADOR DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS (J BRIG)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIII'],
                ['OPERADOR "A" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "B" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 7, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['OPERADOR "C" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 6, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['OPERADOR "D" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // UEB Movimiento y Almacenaje de Productos / Brigada C de MAP
            '01kcpanqgxd9ccsr86sg5zc5pg' => [
                ['OPERADOR DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS (J BRIG)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIII'],
                ['OPERADOR "A" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "B" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 7, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['OPERADOR "C" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 6, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['OPERADOR "D" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // UEB Movimiento y Almacenaje de Productos / Brigada D de MAP
            '01kcpark5x3d6z6470qy176rcy' => [
                ['OPERADOR DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS (J BRIG)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIII'],
                ['OPERADOR "A" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "B" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 7, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['OPERADOR "C" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 6, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['OPERADOR "D" DE MOVIMIENTO Y ALMACENAJE DE PRODUCTOS', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // UEB Producciones y Facilidades Auxiliares
            '01kcmfdghrcf6jna4njgjxaavs' => [
                ['DIRECTOR DE PRODUCCIONES Y FACILIDADES AUXILIARES', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIII'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO DE EQUIPOS E INSTALACIONES INDUSTRIALES', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNOLOGO DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
            ],
            // UEB Producciones y Facilidades Auxiliares / Brigada A de Producciones y Facilidades Auxiliares
            '01kcpasv2xf7yhsx4czxsan9z9' => [
                ['OPERADOR DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIII'],
                ['OPERADOR "B" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "C" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['OPERADOR "D" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Producciones y Facilidades Auxiliares / Brigada B de Producciones y Facilidades Auxiliares
            '01kcpat2wb6k8x099kr00fw4vt' => [
                ['OPERADOR DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIII'],
                ['OPERADOR "B" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "C" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['OPERADOR "D" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Producciones y Facilidades Auxiliares / Brigada C de Producciones y Facilidades Auxiliares
            '01kcpatdqexe6q0cqy0xfpc7k2' => [
                ['OPERADOR DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIII'],
                ['OPERADOR "B" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "C" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['OPERADOR "D" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Producciones y Facilidades Auxiliares / Brigada D de Producciones y Facilidades Auxiliares
            '01kcpattf3g0tm57s195gb7bn0' => [
                ['OPERADOR DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIII'],
                ['OPERADOR "B" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['OPERADOR "C" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['OPERADOR "D" DE PLANTAS DE PROCESOS DEL PETROLEO Y SUS DERIVADOS', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Comercialización y Mercadotécnia
            '01kcmfdxe7hdyknbfwzpy5hmya' => [
                ['DIRECTOR COMERCIALIZACION Y MERCADOTECNIA', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIII'],
                ['CHOFER "D"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // UEB Comercialización y Mercadotécnia / Grupo Técnico de Comercialización
            '01kcpaw31vfemgnazyb36tvk91' => [
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['TECNOLOGO "A" DE PROCESOS INDUSTRIALES', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO "A" EN GESTION ECONOMICA', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // UEB Comercialización y Mercadotécnia / Grupo Marítimo
            '01kcpaxbs9s5ak30ns6t04mg7j' => [
                ['ESPECIALISTA EN RECEPCION Y ENTREGA DE BUQUES TANQUES (ESP. PCPAL)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XVII'],
                ['ESPECIALISTA EN RECEPCION Y ENTREGA DE BUQUES TANQUES', CategoriaOcupacionalEnum::T, 4, NivelEscolarEnum::TECNICO_MEDIO, 'XV'],
            ],
            // UEB Comercialización y Mercadotécnia / Grupo Terrestre
            '01kcpawqddf7sd2w967hpwgyjz' => [
                ['BALANCISTA DISTRIBUIDOR (ESP.PCPAL)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['BALANCISTA DISTRIBUIDOR', CategoriaOcupacionalEnum::T, 9, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // UEB Logística y ATM
            '01kcmfe6a5yfbvejk164zf14f6' => [
                ['DIRECTOR DE LOGISTICA Y ATM', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIII'],
                ['CHOFER "D"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // UEB Logística y ATM / Grupo Compras
            '01kcpb1968mxe0me6e7k435cgq' => [
                ['ESPECIALISTA "A" EN ABASTEC. TECNICO MATERIAL(EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN ABASTECIMIENTO TECNICO MATERIAL', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "A" EN RECURSOS MATERIALES', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TÉCNICO EN ABASTECIMIENTO TECNICO MATERIAL', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
                ['CHOFER "A"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['CHOFER "B"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['CHOFER "C"', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
            ],
            // UEB Logística y ATM / Grupo de Importaciones
            '01kcpb1v2esf3sbc7d0wn09agh' => [
                ['ESPECIALISTA "A" EN ABASTEC. TECNICO MATERIAL(EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN ABASTECIMIENTO TECNICO MATERIAL', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // UEB Logística y ATM / Grupo Almacenes
            '01kcpb29ewwp42rd1t904ax1bk' => [
                ['ESPECIALISTA "A" EN RECURSOS MATERIALES (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN RECURSOS MATERIALES', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "C" EN RECURSOS MATERIALES', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIV'],
                ['BALANCISTA DISTRIBUIDOR', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['TÉCNICO B INTEGRAL EN ACTIVIDADES PECUARIAS Y VETERINARIA', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['TÉCNICO INTEGRAL PARA LAS ACTIVIDADES AGROINDUSTRIAL Y FORESTAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['ENCARGADO DE ALMACEN A', CategoriaOcupacionalEnum::S, 5, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['CHOFER "B"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['DEPENDIENTE A DE ALMACEN', CategoriaOcupacionalEnum::S, 5, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['OPERADOR DE MONTACARGAS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
                ['OPERARIO AGROPECUARIO', CategoriaOcupacionalEnum::O, 3, null, 'V'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 4, null, 'III'],
            ],
            // UEB Logística y ATM / Grupo Mecanización
            '01kcpb2pf0c3gvm9ghma5qjsy3' => [
                ['ESPECIALISTA "A" DEL TRANSPORTE AUTOMOTOR (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVIII'],
                ['ESPECIALISTA "A" DEL TRANSPORTE AUTOMOTOR', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO "A" DEL TRANSPORTE AUTOMOTOR', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['ELECTRICISTA "A" AUTOMOTOR', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'IX'],
                ['MECÁNICO "A" AUTOMOTOR', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['MECÁNICO "B" AUTOMOTOR', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['CARROCERO CHAPISTA A', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['MECÁNICO "C" AUTOMOTOR', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['PAÑOLERO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IV'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 2, null, 'III'],
            ],
            // UEB Laboratorio de Ensayos de Combustible
            '01kcmfetr4qzw7d8kztb9qw59y' => [
                ['DIRECTOR DE LABORATORIO DE ENSAYOS DE COMBUSTIBLE', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIII'],
            ],
            // UEB Laboratorio de Ensayos de Combustible / Grupo Técnico
            '01kcpb38dm6hqg7spnymxcywcd' => [
                ['ESPECIALISTA "A" EN ENSAYOS FISICOS,QUIMICOS Y MECANICOS (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN ENSAYOS FISICOS,QUIMICOS Y MECANICOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO EN ENSAYOS FISICOS,QUIMICOS Y MECANICOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['AUXILIAR GENERAL DE LA INDUSTRIA', CategoriaOcupacionalEnum::O, 2, null, 'VI'],
            ],
            // UEB Laboratorio de Ensayos de Combustible / Grupo Análisis Generales
            '01kcpb3sb96a3zjpw8jay8vs31' => [
                ['ESPECIALISTA "A" EN ENSAYOS FISICOS,QUIMICOS Y MECANICOS (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN ENSAYOS FISICOS,QUIMICOS Y MECANICOS', CategoriaOcupacionalEnum::T, 4, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO EN ENSAYOS FISICOS,QUIMICOS Y MECANICOS', CategoriaOcupacionalEnum::T, 12, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // UEB Laboratorio de Ensayos de Combustible / Grupo Análisis Especiales
            '01kcpb45x5mtfr6z2px8y08e08' => [
                ['ESPECIALISTA "A" EN ENSAYOS FISICOS,QUIMICOS Y MECANICOS (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN ENSAYOS FISICOS,QUIMICOS Y MECANICOS', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO EN ENSAYOS FISICOS,QUIMICOS Y MECANICOS', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // UEB Servicios de Mantenimiento
            '01kcmff40v32fe4rjrym0a4rbt' => [
                ['DIRECTOR UEB SERVICIOS DE MANTENIMIENTO', CategoriaOcupacionalEnum::DE, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXIV'],
                ['CHOFER "D"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // UEB Servicios de Mantenimiento / Área técnica
            '01kcpbvnnn4qwfm95nkvbbegdv' => [
                ['JEFE DE ÁREA TÉCNICA', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXII'],
            ],
            // UEB Servicios de Mantenimiento / Área técnica / Grupo Contratación de Mantenimiento
            '01kcpbxe02gdgze1ect8r6jgc5' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // UEB Servicios de Mantenimiento / Área técnica / Grupo Planificación y control del Mantenimiento
            '01kcpbzsp9j2v6ax3p09b8j0ae' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 4, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // UEB Servicios de Mantenimiento / Área técnica / Grupo Técnico Eléctrico
            '01kcpc0deaxarq5pysn2ztsf05' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 3, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // UEB Servicios de Mantenimiento / Área técnica / Grupo Diseño y piezas de repuesto
            '01kcpc2pcbw33jjwka10yg7wvp' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // UEB Servicios de Mantenimiento / Área técnica / Grupo Equipos Dinámicos
            '01kcpc4xep5wxndkarpe5jyvve' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 5, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // UEB Servicios de Mantenimiento / Área técnica / Grupo Equipos Estáticos
            '01kcpcrj96efa4y2xvd0dp366w' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 4, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución
            '01kcpbwcqsa071ppd8j3zz5rb2' => [
                ['JEFE DE ÁREA DE EJECUCIÓN', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XXII'],
                ['CHOFER OPERADOR "A" DE GRUA CAMION', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'IX'],
                ['OPERARIO “A” DE WINCHE Y ASCENSOR DE FACHADA', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['CHOFER "D"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'V'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Mecánica General
            '01kcpdfajy37p8semstt2zgznd' => [
                ['JEFE DE TALLER MECANICA GENERAL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['PAÑOLERO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IV'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Mecánica General / Grupo Técnico de Mecánica
            '01kcpdk7qpa8dc2wb77gzbvk2z' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVIII'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Mecánica General / Brigada de Refrigeración y Climatización
            '01kcpdm3k9qj6qx5jxqpacqykt' => [
                ['MECANICO EN CLIMATIZACION Y REFRIGERACION (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['MECANICO EN CLIMATIZACION Y REFRIGERACION', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 1, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Mecánica General / Brigada de Maquinado
            '01kcpdvafjr9yycafgbecm9mzz' => [
                ['MECANICO DE TALLER "A" (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['MECANICO DE TALLER "A"', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['OPERARIO DE MAQUINAS HERRAMIENTAS "A"', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['OPERARIO DE MAQUINAS HERRAMIENTAS "C"', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 2, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Mecánica General / Brigada Mecánica 1
            '01kcpdvxa0g1y5n2kwbkrbxh11' => [
                ['MECANICO "A" DE MANTENIMIENTO INDUSTRIAL (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['MECANICO "A" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['MECANICO "B" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['MECANICO "C" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['AJUSTADOR REPARADOR "A"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['MECANICO DE DIESEL "A"', CategoriaOcupacionalEnum::O, 1, null, 'VII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 1, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Mecánica General / Brigada Mecánica 2
            '01kcpdw8axzcr0qvrnpg1w0ff4' => [
                ['MECANICO "A" DE MANTENIMIENTO INDUSTRIAL (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['MECANICO "A" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['MECANICO "B" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['MECANICO "C" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 2, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Mecánica General / Brigada Mecánica 3
            '01kcpdwsn01bssk8mqg3eq81w4' => [
                ['MECANICO "A" DE MANTENIMIENTO INDUSTRIAL (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['MECANICO "A" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['MECANICO "B" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 2, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Mecánica General / Brigada Mecánica 4
            '01kcpdxp0htrwkp0b9ss6dpqjz' => [
                ['MECANICO "A" DE MANTENIMIENTO INDUSTRIAL (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['MECANICO "A" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['MECANICO "B" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['MECANICO "C" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Mecánica General / Brigada Mecánica de Sistema contra incendio
            '01m37bf6kcs611zj3x8rqepfb5' => [
                ['MECANICO "C" DE MANTENIMIENTO INDUSTRIAL (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XII'],
                ['MECANICO "C" DE MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 2, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Pailería y Soldadura
            '01kcpdyfnghzbtt7rajkqnxxpc' => [
                ['JEFE DE TALLER DE PAILERIA Y SOLDADURA', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['PAILERO INDUSTRIAL "B" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['CHOFER "B"', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['PAÑOLERO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IV'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 4, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Pailería y Soldadura / Grupo Técnico de Pailería y Soldadura
            '01kcpdz27nnqw60rwgz3v2xpar' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVIII'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Pailería y Soldadura / Brigada de Sistema contra incendio
            '01kcpdzq442f6gqv22mc3yhkad' => [
                ['PAILERO INDUSTRIAL "B" PARA LA CONSTRUCCION (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIII'],
                ['PAILERO INDUSTRIAL "B" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['PAILERO INDUSTRIAL "C" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 1, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Pailería y Soldadura / Brigada de Soldadura
            '01kcpe02m7p38fmtk9283vkrz6' => [
                ['SOLDADOR "A" (JEFE DE BRIGADA)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIII'],
                ['SOLDADOR "A"', CategoriaOcupacionalEnum::O, 6, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['SOLDADOR "B"', CategoriaOcupacionalEnum::O, 2, null, 'IX'],
                ['SOLDADOR "C"', CategoriaOcupacionalEnum::O, 3, null, 'VIII'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Pailería y Soldadura / Brigada Pailería 1
            '01kcpe0hb0nmxvqp9h93nxcx9p' => [
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['PAILERO INDUSTRIAL "B" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 3, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['PAILERO INDUSTRIAL "C" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 4, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Pailería y Soldadura / Brigada Pailería 2
            '01kcpe0yvk9sewjw8g5gv0nyka' => [
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['PAILERO INDUSTRIAL "B" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['PAILERO INDUSTRIAL "C" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 4, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Pailería y Soldadura / Brigada Pailería 3
            '01kcpe1csd401me7v9bt4d1g58' => [
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XIV'],
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['PAILERO INDUSTRIAL "B" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['PAILERO INDUSTRIAL "C" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 2, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Pailería y Soldadura / Brigada Pailería 4
            '01kcpe23hfjf9mqdtb8758m8hc' => [
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['PAILERO INDUSTRIAL "B" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Eléctrico
            '01kcpe2trws18y2w5vj3p8n8w7' => [
                ['JEFE DE TALLER ELECTRICO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['TECNICO EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['ELECTRICISTA "B" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['ELECTRICISTA "C" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['PAÑOLERO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IV'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Eléctrico / Grupo Sistema de Potencia
            '01kcpe3e2p4bxxb9g6k39aqpk2' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVIII'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 2, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "C" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['OPERADOR "B" DE SUBESTACIONES ELECTRICAS', CategoriaOcupacionalEnum::O, 8, NivelEscolarEnum::TECNICO_MEDIO, 'X'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Eléctrico / Brigada de Línea
            '01kcpe3xwrxhfx1g4yn80f8dn4' => [
                ['ELECTRICISTA "A" DE MANTENIMIENTO (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIV'],
                ['ELECTRICISTA "A" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['ELECTRICISTA "B" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'X'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Eléctrico / Brigada de Enrollado y Reparación de Motores
            '01kcpe4ephmftpr4qdeptks25j' => [
                ['ELECTRICISTA "A" DE MANTENIMIENTO (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIV'],
                ['ELECTRICISTA "A" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['ELECTRICISTA "C" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['ELECTRICISTA ENROLLADOR "B"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['ELECTRICISTA ENROLLADOR "C"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IX'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Eléctrico / Brigada de Mantenimiento Eléctrico de Refinación
            '01kcpe5549zjjjvk4ha5wnf5gr' => [
                ['ELECTRICISTA "A" DE MANTENIMIENTO (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['ELECTRICISTA "A" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['ELECTRICISTA "B" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['ELECTRICISTA "C" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Eléctrico / Brigada de Mantenimiento Eléctrico de MAP
            '01kcpe5q83zz7tn6aadmwf4vk6' => [
                ['ELECTRICISTA "A" DE MANTENIMIENTO (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['ELECTRICISTA "A" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['ELECTRICISTA "B" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['ELECTRICISTA "C" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 1, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller Eléctrico / Brigada de Mantenimiento Eléctrico de Facilidades Auxiliares
            '01kcpe6c25fyxkvjan838jsaxf' => [
                ['ELECTRICISTA "A" DE MANTENIMIENTO (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['ELECTRICISTA "A" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['ELECTRICISTA "B" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['ELECTRICISTA "C" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de construcción civil
            '01kcpehgpsdfqv644cssjwr3cs' => [
                ['JEFE DE TALLER CONSTRUCCION CIVIL', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVIII'],
                ['CHOFER "D"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'V'],
                ['PAÑOLERO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'IV'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de construcción civil / Grupo Técnico de Construcción Civil
            '01kcpej5vxj1ddjh58xc3prgd0' => [
                ['ESPECIALISTA "B" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVII'],
                ['ESPECIALISTA "B" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XV'],
                ['CHOFER "B"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de construcción civil / Brigada de Aislamiento Térmico
            '01kcpejvpkq6ek6b2jjdky4qqs' => [
                ['OPERARIO “A” DE REVESTIMIENTO Y AISLAMIENTO TÉRMICO (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['OPERARIO “A” DE REVESTIMIENTO Y AISLAMIENTO TÉRMICO', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 3, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de construcción civil / Brigada Mantenimiento General
            '01kcpekxs3xhyp815d02x1g8qv' => [
                ['OPERADOR GENERAL DE MANTENIMIENTO Y REPARACION (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['PINTOR DE LA CONSTRUCCIÓN', CategoriaOcupacionalEnum::O, 5, null, 'V'],
                ['OPERADOR GENERAL DE MANTENIMIENTO Y REPARACION', CategoriaOcupacionalEnum::O, 4, null, 'V'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 3, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de construcción civil / Brigada Civil
            '01kcpem7kz808m78wnxc6wz4c1' => [
                ['ALBAÑIL REVERBERISTA "A" (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIII'],
                ['ALBAÑIL REVERBERISTA "A"', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['CARPINTERO ENCOFRADOR "A"', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['OPERADOR DE MARTILLO', CategoriaOcupacionalEnum::O, 1, null, 'VII'],
                ['PLOMERO INSTALADOR "A"', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 5, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Fabricación y Recuperación de Piezas
            '01kcpenebkscdvf0z23k5y3dq6' => [
                ['JEFE TALLER FABRICAC Y RECUPERAC PIEZAS', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIX'],
                ['TECNICO EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['PAÑOLERO', CategoriaOcupacionalEnum::O, 1, null, 'IV'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Fabricación y Recuperación de Piezas / Grupo de Tecnología y Programación
            '01kcpep412yq82kqs1w024tw16' => [
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL (EP)', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVIII'],
                ['ESPECIALISTA "A" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XVI'],
                ['ESPECIALISTA "B" EN MANTENIMIENTO INDUSTRIAL', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XV'],
                ['TÉCNICO EN NORMALIZACIÓN', CategoriaOcupacionalEnum::T, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Fabricación y Recuperación de Piezas / Brigada de Ajustadores y Reparadores
            '01kcpepr3zv62fdh483zter5cp' => [
                ['AJUSTADOR REPARADOR "A" (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XIV'],
                ['ELECTRICISTA "A" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['ELECTRICISTA "C" DE MANTENIMIENTO', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VII'],
                ['AJUSTADOR REPARADOR "B"', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 1, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Fabricación y Recuperación de Piezas / Brigada de Maquinado
            '01kcpfb2trdh85ejrdd0j5ecxn' => [
                ['OPERARIO DE MAQUINAS HERRAMIENTAS "A" (Jefe de Brigada)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIV'],
                ['MECANICO DE TALLER "A"', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'XI'],
                ['OPERARIO DE MAQUINAS HERRAMIENTAS "A"', CategoriaOcupacionalEnum::O, 4, NivelEscolarEnum::NOVENO_GRADO, 'X'],
                ['OPERARIO DE MAQUINAS HERRAMIENTAS "C"', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 1, null, 'III'],
            ],
            // UEB Servicios de Mantenimiento / Área de ejecución / Taller de Fabricación y Recuperación de Piezas / Brigada de Estampado y Pailería
            '01kcpg5y1pfs26f5rvh17kby5h' => [
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION (JB)', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NIVEL_SUPERIOR, 'XIV'],
                ['PAILERO INDUSTRIAL "A" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::TECNICO_MEDIO, 'XI'],
                ['PAILERO INDUSTRIAL "C" PARA LA CONSTRUCCION', CategoriaOcupacionalEnum::O, 1, NivelEscolarEnum::NOVENO_GRADO, 'VIII'],
                ['TRAZADOR', CategoriaOcupacionalEnum::O, 2, NivelEscolarEnum::NOVENO_GRADO, 'VI'],
                ['SOLDADOR "B"', CategoriaOcupacionalEnum::O, 1, null, 'IX'],
                ['AYUDANTE', CategoriaOcupacionalEnum::O, 1, null, 'III'],
            ],
        ];

        $cargoIdsPorNombre = Cargo::query()->pluck('id', 'name')->all();

        $escalaIdsPorGrupo = EscalaSalarial::query()->pluck('id', 'grupo')->all();

        foreach ($plantilla as $areaId => $cargos) {
            foreach ($cargos as [$nombreCargo, $categoriaOcupacional, $plazas, $nivelEscolar, $grupoEscala]) {
                $cargoId = $cargoIdsPorNombre[$nombreCargo] ??= Cargo::create(['name' => $nombreCargo])->id;

                $escalaSalarialId = $escalaIdsPorGrupo[$grupoEscala]
                    ?? throw new RuntimeException("No existe la escala salarial del grupo [{$grupoEscala}]. Ejecute EscalaSalarialSeeder antes.");

                AreaCargo::updateOrCreate(
                    ['area_id' => $areaId, 'cargo_id' => $cargoId],
                    [
                        'plazas' => $plazas,
                        'categoria_ocupacional' => $categoriaOcupacional,
                        'nivel_escolar' => $nivelEscolar,
                        'escala_salarial_id' => $escalaSalarialId,
                    ],
                );
            }
        }
    }
}
