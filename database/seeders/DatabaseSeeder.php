<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Siempre crea el administrador. Los datos de ejemplo solo se cargan fuera de producción
     * o si se pide expresamente con: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);
        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
