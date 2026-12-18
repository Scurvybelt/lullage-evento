<?php

namespace App\Services\Verification;

use App\Models\Event;
use App\Models\ValidFolio;

/** Usa la tabla valid_folios, que se llena importando un CSV desde el admin. */
class CsvSalesLookup implements SalesLookup
{
    public function isAvailable(Event $event): bool
    {
        return ValidFolio::where('event_id', $event->id)->exists();
    }

    public function find(Event $event, string $folioNormalized): ?array
    {
        $row = ValidFolio::where('event_id', $event->id)->where('folio_normalized', $folioNormalized)->first();

        return $row ? ['folio' => $row->folio_normalized, 'total' => $row->total !== null ? (float) $row->total : null] : null;
    }
}
