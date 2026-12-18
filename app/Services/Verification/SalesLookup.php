<?php

namespace App\Services\Verification;

use App\Models\Event;

/**
 * Cruce del folio contra las ventas reales de Lullage.
 * Adaptadores: NullSalesLookup (sin cruce) y CsvSalesLookup (folios válidos importados desde el admin).
 * Para conectar un sistema real de ventas, implementar esta interfaz y registrarla en AppServiceProvider.
 */
interface SalesLookup
{
    /** ¿Hay datos de ventas contra los cuales cruzar para este evento? */
    public function isAvailable(Event $event): bool;

    /** @return array{folio:string,total:?float}|null null si el folio no existe en las ventas */
    public function find(Event $event, string $folioNormalized): ?array;
}
