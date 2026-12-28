<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GenerarUsuariosPorCargo extends Command
{
    protected $signature = 'users:generar-por-cargo';
    protected $description = 'Genera un usuario por cada cargo existente con formato cargo@planificacion.test';

    public function handle(): int
    {
        // 🔑 Usar DB::table en lugar del modelo para evitar el problema del id
        $cargos = DB::table('chumano_cargos')->get();

        $creados = 0;
        $existentes = 0;
        $sinArea = 0;
        $errores = 0;

        foreach ($cargos as $cargo) {
            $slug = Str::slug($cargo->name, '-');
            $email = $slug . '@planificacion.test';

            // Si ya existe, saltar
            if (User::where('email', $email)->exists()) {
                $existentes++;
                continue;
            }

            // Buscar el área asociada al cargo (si tiene)
            $areaId = null;
            $areaCargo = DB::table('chumano_area_cargo')
                ->where('cargo_id', $cargo->id)
                ->first();

            if ($areaCargo) {
                $areaId = $areaCargo->area_id;
            } else {
                $sinArea++;
            }

            try {
                User::create([
                    'name' => $cargo->name,
                    'email' => $email,
                    'password' => Hash::make('12345678'),
                    'cargo_id' => $cargo->id,   // 🔑 UUID real del cargo
                    'area_id' => $areaId,
                    'email_verified_at' => now(),
                ]);
                $creados++;
            } catch (\Exception $e) {
                $this->error("Error con cargo {$cargo->name}: {$e->getMessage()}");
                $errores++;
            }
        }

        $this->info("Usuarios creados: {$creados}");
        $this->info("Usuarios ya existentes (saltados): {$existentes}");
        $this->info("Cargos sin área asignada: {$sinArea}");
        $this->info("Errores: {$errores}");

        return self::SUCCESS;
    }
}