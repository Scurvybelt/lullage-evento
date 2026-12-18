<?php

namespace App\Services\Verification;

use App\Models\TicketSubmission;

/** Implementación vacía: el hosting compartido normalmente no tiene OCR. */
class NullTicketReader implements TicketReader
{
    public function read(TicketSubmission $submission): ?string
    {
        return null;
    }
}
