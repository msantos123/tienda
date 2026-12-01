<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Crea o actualiza el usuario SuperAdmin central usando variables de entorno.
     */
    public function run(): void
    {
        $email = env('SUPERADMIN_EMAIL');
        $password = env('SUPERADMIN_PASSWORD');
        $name = env('SUPERADMIN_NAME', 'Super Admin');

        if (empty($email) || empty($password)) {
            $this->command->warn('Define SUPERADMIN_EMAIL y SUPERADMIN_PASSWORD en el archivo .env antes de ejecutar SuperAdminSeeder.');
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        $this->command->info("SuperAdmin '{$email}' creado/actualizado correctamente.");
    }
}
