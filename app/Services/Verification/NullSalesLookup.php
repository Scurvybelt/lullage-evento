<?php

namespace App\Services\Verification;

use App\Models\Event;

class NullSalesLookup implements SalesLookup
{
    public function isAvailable(Event $event): bool
    {
        return false;
    }

    public function find(Event $event, string $folioNormalized): ?array
    {
        return null;
    }
}
