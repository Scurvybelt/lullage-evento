<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Un solo Mailable parametrizado por tipo. Tipos:
 * received, correction_received, approved, needs_info, waitlist, promoted, rejected, cancelled
 */
class RegistrationNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public const SUBJECTS = [
        'received' => 'Recibimos tu ticket — está en revisión',
        'correction_received' => 'Recibimos tu corrección — está en revisión',
        'approved' => '¡Tu lugar está confirmado!',
        'needs_info' => 'Necesitamos que corrijas tu registro',
        'waitlist' => 'Estás en la lista de espera',
        'promoted' => '¡Se liberó un lugar y ya estás dentro!',
        'rejected' => 'Sobre tu registro',
        'cancelled' => 'Tu lugar fue cancelado',
    ];

    public function __construct(public Registration $registration, public string $type, public ?string $reason = null)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: self::SUBJECTS[$this->type].' · '.$this->registration->event->name);
    }

    public function content(): Content
    {
        $r = $this->registration->loadMissing('event', 'eventClass');

        return new Content(
            view: 'emails.'.$this->type,
            with: [
                'registration' => $r,
                'event' => $r->event,
                'class' => $r->eventClass,
                'reason' => $this->reason,
                'statusUrl' => $r->statusUrl(),
                'resubmitUrl' => $r->resubmitUrl(),
            ],
        );
    }
}
