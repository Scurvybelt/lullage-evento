<?php

namespace App\Services\Verification;

use App\Models\TicketSubmission;

/**
 * Lector de texto del ticket (OCR). Es opcional: solo apoya al administrador.
 * Devuelve null si no hay lector disponible o no pudo leer.
 */
interface TicketReader
{
    public function read(TicketSubmission $submission): ?string;
}
