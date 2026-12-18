<?php

namespace App\Services;

use App\Mail\RegistrationNotification;
use App\Models\Registration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Envía los correos al participante. Un fallo de correo nunca debe romper el flujo ni escribir datos personales en logs. */
class Notifier
{
    public function send(Registration $registration, string $type, ?string $reason = null): void
    {
        try {
            Mail::to($registration->email)->queue(new RegistrationNotification($registration, $type, $reason));
        } catch (\Throwable $e) {
            Log::error('No se pudo enviar el correo', ['registration' => $registration->id, 'type' => $type, 'error' => get_class($e)]);
        }
    }
}
