<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Crea el primer usuario para poder entrar al sistema.
// Ejecutar con: php artisan db:seed --class=AdminSeeder
// IMPORTANTE: cambia la contraseña después de entrar por primera vez.
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@lavanderia.com'],
            ['name' => 'Administrador', 'rol' => 'admin', 'password' => 'lavanderia2026']
        );
    }
}
