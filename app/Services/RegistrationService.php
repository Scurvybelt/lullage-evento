<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Services\Verification\TicketVerifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Flujos de la persona: registrarse y reenviar una corrección. */
class RegistrationService
{
    public function __construct(
        private TicketIngestor $ingestor,
        private TicketVerifier $verifier,
        private StatusTransitioner $transitioner,
        private Notifier $notifier,
    ) {}

    /**
     * @param  array{name:string,email:string,phone:string,event_class_id:int,folio:string,store:string,purchase_date:string,total:float}  $data
     */
    public function register(Event $event, array $data, UploadedFile $file): Registration
    {
        $email = mb_strtolower(trim($data['email']));

        $registration = DB::transaction(function () use ($event, $data, $file, $email) {
            // Una persona (correo) solo puede tener un registro activo por evento.
            $exists = Registration::where('event_id', $event->id)->where('email', $email)->active()->lockForUpdate()->exists();
            if ($exists) {
                throw ValidationException::withMessages(['email' => 'Ya existe un registro activo con este correo para este evento.']);
            }
            $class = $event->classes()->whereKey($data['event_class_id'])->first();
            if (! $class) {
                throw ValidationException::withMessages(['event_class_id' => 'Elige una clase válida.']);
            }

            $registration = Registration::create([
                'event_id' => $event->id,
                'event_class_id' => $class->id,
                'name' => trim($data['name']),
                'email' => $email,
                'phone' => trim($data['phone']),
                'status' => RegistrationStatus::Enviado,
                'consent_at' => now(),
                'access_expires_at' => ($event->starts_at ?? now())->copy()->addDays(config('tickets.status_link_days_after_event'))->max(now()->addDays(30)),
            ]);
            $registration->histories()->create([
                'actor' => 'Participante', 'action' => 'registro', 'from_status' => null,
                'to_status' => RegistrationStatus::Enviado->value, 'reason' => null,
            ]);

            $submission = $this->ingestor->ingest($registration, $data, $file);
            $this->verifier->verify($submission);
            $this->transitioner->transition($registration, RegistrationStatus::EnRevision, 'verificacion', null, null, [], 'Sistema');

            return $registration;
        });

        $this->notifier->send($registration, 'received');

        return $registration;
    }

    /**
     * @param  array{folio:string,store:string,purchase_date:string,total:float}  $data
     */
    public function resubmit(Registration $registration, array $data, ?UploadedFile $file): Registration
    {
        $registration = DB::transaction(function () use ($registration, $data, $file) {
            $registration = Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
            if (! $registration->canResubmit()) {
                throw ValidationException::withMessages(['ticket' => 'Ya no es posible reenviar este registro.']);
            }
            $previous = $registration->submission;
            $submission = $this->ingestor->ingest($registration, $data, $file, $previous);
            $this->verifier->verify($submission);
            $this->transitioner->transition($registration, RegistrationStatus::EnRevision, 'reenvio', null, null, [
                'resubmit_count' => $registration->resubmit_count + 1,
                'resubmit_token' => null,
                'resubmit_expires_at' => null,
            ], 'Participante');

            return $registration;
        });

        $this->notifier->send($registration, 'correction_received');

        return $registration;
    }
}
