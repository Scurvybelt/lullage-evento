<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Crea (o actualiza) el administrador inicial a partir de ADMIN_NAME, ADMIN_EMAIL y ADMIN_PASSWORD del .env. */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if (! $email || ! $password) {
            $this->command?->warn('Define ADMIN_EMAIL y ADMIN_PASSWORD en el .env para crear el administrador.');

            return;
        }
        User::updateOrCreate(['email' => mb_strtolower($email)], [
            'name' => env('ADMIN_NAME', 'Administrador'),
            'password' => Hash::make($password),
            'is_admin' => true,
        ])->forceFill(['email_verified_at' => now()])->save();
    }
}
