<?php
// Genera las fotos de ticket de prueba para Playwright (solo para pruebas). Uso: php e2e/make-fixtures.php
require __DIR__.'/../vendor/autoload.php';

use Database\Factories\TicketImageFactory as Img;

$dir = __DIR__.'/fixtures';
@mkdir($dir, 0777, true);
foreach (range(1, 8) as $n) {
    file_put_contents("$dir/ticket-$n.jpg", Img::make(['seed' => 5000 + $n, 'folio' => "E2E-$n", 'total' => 1500 + $n]));
}
file_put_contents("$dir/ticket-borroso.jpg", Img::make(['seed' => 6000, 'blur' => true]));
file_put_contents("$dir/ticket-corregido.jpg", Img::make(['seed' => 6001, 'folio' => 'E2E-FIX']));
file_put_contents("$dir/no-es-imagen.jpg", 'esto no es una imagen');
echo "Fixtures listos\n";
