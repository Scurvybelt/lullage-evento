<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Para hostings sin SSH ni cron utilizable: permite migrar o correr las tareas programadas
 * visitando una URL secreta. Se deshabilita dejando MAINTENANCE_TOKEN vacío.
 */
class MaintenanceController extends Controller
{
    public function __invoke(Request $request, string $token, string $task)
    {
        $secret = (string) config('tickets.maintenance_token');
        abort_unless($secret !== '' && hash_equals($secret, $token), 404);

        $commands = [
            'migrar' => ['migrate', ['--force' => true]],
            'tareas' => ['schedule:run', []],
            'cola' => ['queue:work', ['--stop-when-empty' => true, '--max-time' => 40, '--tries' => 3]],
            'cache' => ['optimize:clear', []],
            'admin' => ['db:seed', ['--class' => 'AdminSeeder', '--force' => true]], // crea el admin desde el .env
        ];
        abort_unless(isset($commands[$task]), 404);

        [$command, $args] = $commands[$task];
        Artisan::call($command, $args);

        return response("OK\n".trim(Artisan::output()), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
