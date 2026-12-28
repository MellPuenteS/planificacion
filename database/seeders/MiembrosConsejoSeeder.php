<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class MiembrosConsejoSeeder extends Seeder
{
    public function run(): void
    {
        $roles = ['director', 'especialista_principal'];

        $users = User::role($roles)->get();

        foreach ($users as $user) {
            $user->update(['es_miembro_consejo' => true]);
        }
    }
}