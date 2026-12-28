<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class TrabajadoresSeeder extends Seeder
{
    private const TOTAL = 600;

    public function run(): void
    {
        foreach (['administrador', 'director', 'especialista', 'especialista_principal', 'trabajador'] as $rol) {
            Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web']);
        }

        $areas = DB::table('chumano_areas')->pluck('id')->all();

        if (empty($areas)) {
            $this->command->warn('No hay áreas. Ejecuta AreaSeeder primero.');
            return;
        }

        // Cargos directivos (los que contienen "DIRECTOR" en el nombre)
        $cargosDirectivos = DB::table('chumano_cargos')
            ->where('name', 'like', '%DIRECTOR%')
            ->pluck('id')
            ->all();

        // Mapa cargo directivo -> user_id asignado (para no repetir)
        $directivosAsignados = []; // [cargo_id => user_id]

        $nombres = [
            'Ana', 'Luis', 'María', 'Carlos', 'Yusmila', 'Pedro', 'Laura', 'Jorge',
            'Diana', 'Miguel', 'Sofía', 'Raúl', 'Elena', 'Roberto', 'Patricia', 'Andrés',
            'Jennifer', 'Fernando', 'Isabel', 'Manuel', 'Rosa', 'Alberto', 'Teresa', 'Víctor',
            'Lucía', 'Sergio', 'Carmen', 'Daniel', 'Marta', 'Javier', 'Pilar', 'Óscar',
            'Osmar', 'Alfonso', 'Osmer', 'Lisandra', 'Yamnet', 'Claudia', 'Daniela',
        ];

        $apellidos = [
            'Pérez', 'Gómez', 'Rodríguez', 'Fernández', 'Torres', 'Sánchez', 'Díaz', 'Ramírez',
            'Castillo', 'Herrera', 'Morales', 'Vega', 'Ruiz', 'Mendoza', 'Cruz', 'Rojas',
            'Ortiz', 'Vargas', 'Castro', 'Ramos', 'Guzmán', 'Ríos', 'Aguilar', 'Silva',
            'Núñez', 'Campos', 'Reyes', 'Cortés', 'Medina', 'Fuentes', 'Salazar', 'Pardo',
        ];

        $rolTrabajador = Role::where('name', 'trabajador')->first();

        $this->command->info('Generando ' . self::TOTAL . ' trabajadores...');
        $bar = $this->command->getOutput()->createProgressBar(self::TOTAL);
        $bar->start();

        DB::transaction(function () use ($areas, $cargosDirectivos, &$directivosAsignados, $nombres, $apellidos, $rolTrabajador, $bar) {
            for ($i = 1; $i <= self::TOTAL; $i++) {
                $nombre = $nombres[array_rand($nombres)] . ' ' . $apellidos[array_rand($apellidos)] . ' ' . $apellidos[array_rand($apellidos)];
                $email = sprintf('trabajador%04d@planificacion.test', $i);

                // Elegir un área al azar
                $areaId = $areas[array_rand($areas)];

                // Cargos del área
                $cargosDeArea = DB::table('chumano_area_cargo')
                    ->where('area_id', $areaId)
                    ->pluck('cargo_id')
                    ->all();

                if (empty($cargosDeArea)) {
                    continue;
                }

                // Filtrar directivos ya asignados
                $cargosDisponibles = array_values(array_filter(
                    $cargosDeArea,
                    function ($cargoId) use ($cargosDirectivos, $directivosAsignados) {
                        $esDirectivo = in_array($cargoId, $cargosDirectivos, true);
                        if ($esDirectivo && isset($directivosAsignados[$cargoId])) {
                            return false; // directivo ya ocupado
                        }
                        return true;
                    }
                ));

                if (empty($cargosDisponibles)) {
                    // Si todos los cargos del área son directivos y ya están ocupados, usar el primero no directivo general o saltar
                    $cargosNoDirectivos = array_values(array_diff($cargosDeArea, $cargosDirectivos));
                    if (empty($cargosNoDirectivos)) {
                        continue;
                    }
                    $cargoId = $cargosNoDirectivos[array_rand($cargosNoDirectivos)];
                } else {
                    $cargoId = $cargosDisponibles[array_rand($cargosDisponibles)];
                }

                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => $nombre,
                        'password' => Hash::make('12345678'),
                        'area_id' => $areaId,
                        'cargo_id' => $cargoId,
                    ]
                );

                // Si el cargo asignado es directivo, marcarlo como ocupado y al usuario como miembro
                if (in_array($cargoId, $cargosDirectivos, true) && ! isset($directivosAsignados[$cargoId])) {
                    $directivosAsignados[$cargoId] = $user->id;
                    $user->update(['es_miembro_consejo' => true]);
                }

                if ($rolTrabajador && ! $user->hasRole('trabajador')) {
                    $user->assignRole($rolTrabajador);
                }

                $bar->advance();
            }

            // Asegurar que los 14 cargos directivos tengan un usuario asignado
            // Si alguno quedó sin asignar (porque el área no lo tenía o el sorteo no lo eligió), buscamos/creamos un usuario para ese cargo.
            $faltantes = array_diff($cargosDirectivos, array_keys($directivosAsignados));

            foreach ($faltantes as $cargoId) {
                // Buscar área del cargo en chumano_area_cargo
                $areaId = DB::table('chumano_area_cargo')->where('cargo_id', $cargoId)->value('area_id');

                // Crear un usuario nuevo para ese cargo directivo
                $i = self::TOTAL + count($directivosAsignados) + 1;
                $email = sprintf('directivo%02d@planificacion.test', $i);
                $nombre = 'Directivo ' . $cargoId;

                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => $nombre,
                        'password' => Hash::make('12345678'),
                        'area_id' => $areaId,
                        'cargo_id' => $cargoId,
                        'es_miembro_consejo' => true,
                    ]
                );

                if ($rolTrabajador && ! $user->hasRole('trabajador')) {
                    $user->assignRole($rolTrabajador);
                }

                $directivosAsignados[$cargoId] = $user->id;
            }
        });

        $bar->finish();
        $this->command->newLine();
        $this->command->info('Seeder de trabajadores completado.');
        $this->command->info('Cargos directivos asignados: ' . count($directivosAsignados) . ' de ' . count($cargosDirectivos));
    }
}