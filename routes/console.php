<?php

use App\Services\ReviewService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('lullage:expirar-reenvios', function (ReviewService $review) {
    $this->info('Registros vencidos: '.$review->expireResubmissions());
})->purpose('Rechaza por vencimiento los registros que no reenviaron su corrección a tiempo');

Artisan::command('lullage:promover-lista', function (ReviewService $review) {
    $this->info('Promovidos desde la lista de espera: '.$review->promoteAll());
})->purpose('Aprueba a quien sigue en la lista de espera si hay lugares libres');

// Un solo cron de cPanel cada minuto:  php artisan schedule:run
Schedule::command('lullage:promover-lista')->everyMinute()->withoutOverlapping();
Schedule::command('lullage:expirar-reenvios')->everyFiveMinutes()->withoutOverlapping();
// Procesa la cola 'database' sin worker permanente (sale cuando se vacía o a los 50 s)
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping()
    ->when(fn () => config('queue.default') === 'database');
