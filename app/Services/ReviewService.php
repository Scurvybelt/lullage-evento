<?php

namespace App\Services;

use App\Enums\RegistrationStatus as S;
use App\Models\EventClass;
use App\Models\Registration;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Acciones del administrador y reglas de cupo. El sistema nunca aprueba por su cuenta
 * a alguien que el administrador no haya aprobado: la única aprobación automática es
 * pasar de la lista de espera (ya validada por el administrador) cuando se libera un lugar.
 */
class ReviewService
{
    public function __construct(private StatusTransitioner $transitioner, private Notifier $notifier) {}

    public function approve(Registration $r, User $admin): Registration
    {
        $this->ensure($r, [S::EnRevision, S::ListaDeEspera], 'aprobar');

        $r = DB::transaction(function () use ($r, $admin) {
            $class = EventClass::whereKey($r->event_class_id)->lockForUpdate()->firstOrFail();
            if ($class->isFull()) {
                throw new DomainException('La clase «'.$class->name.'» no tiene cupo. Mándalo a la lista de espera.');
            }

            return $this->transitioner->transition($r, S::Aprobado, 'aprobar', $admin, null, [
                'approved_at' => now(), 'resubmit_token' => null, 'resubmit_expires_at' => null,
            ]);
        });
        $this->notifier->send($r, 'approved');

        return $r;
    }

    public function requestCorrection(Registration $r, User $admin, ?string $reason): Registration
    {
        $this->ensure($r, [S::EnRevision], 'pedir corrección');
        $reason = $this->requireReason($reason);
        if ($r->resubmit_count >= config('tickets.max_resubmits')) {
            throw new DomainException('Esta persona ya usó sus '.config('tickets.max_resubmits').' reenvíos. Decide aprobar, mandar a lista de espera o rechazar.');
        }
        $event = $r->event;
        if ($event->resubmitDeadlinePassed()) {
            throw new DomainException('Ya pasó la fecha límite de reenvíos de este evento. Decide aprobar, mandar a lista de espera o rechazar.');
        }
        $expires = now()->addDays(config('tickets.resubmit_link_days'));
        if ($event->resubmit_deadline && $event->resubmit_deadline->lt($expires)) {
            $expires = $event->resubmit_deadline;
        }

        $r = $this->transitioner->transition($r, S::FaltaInformacion, 'pedir_correccion', $admin, $reason, [
            'resubmit_token' => Str::random(48), 'resubmit_expires_at' => $expires,
        ]);
        $this->notifier->send($r, 'needs_info', $reason);

        return $r;
    }

    public function waitlist(Registration $r, User $admin, ?string $reason = null): Registration
    {
        $this->ensure($r, [S::EnRevision], 'mandar a lista de espera');
        if (! $r->eventClass->isFull()) {
            throw new DomainException('Aún hay cupo en esta clase: apruébalo directamente.');
        }

        $r = $this->transitioner->transition($r, S::ListaDeEspera, 'lista_de_espera', $admin, $reason, ['waitlisted_at' => now()]);
        $this->notifier->send($r, 'waitlist');

        return $r;
    }

    public function reject(Registration $r, User $admin, ?string $reason): Registration
    {
        $this->ensure($r, [S::EnRevision, S::ListaDeEspera, S::FaltaInformacion], 'rechazar');
        $reason = $this->requireReason($reason);

        $r = $this->transitioner->transition($r, S::Rechazado, 'rechazar', $admin, $reason, [
            'resubmit_token' => null, 'resubmit_expires_at' => null,
        ]);
        $this->notifier->send($r, 'rejected', $reason);

        return $r;
    }

    /** Cancela un lugar aprobado y libera el cupo (promueve a quien sigue en la lista). */
    public function cancel(Registration $r, User $admin, ?string $reason): Registration
    {
        $this->ensure($r, [S::Aprobado], 'cancelar');
        $reason = $this->requireReason($reason);

        $r = $this->transitioner->transition($r, S::Cancelado, 'cancelar', $admin, $reason);
        $this->notifier->send($r, 'cancelled', $reason);
        $this->promoteWaitlist($r->eventClass);

        return $r;
    }

    /**
     * Si hay lugares libres, aprueba en orden a quienes esperan. Devuelve cuántos promovió.
     */
    public function promoteWaitlist(EventClass $class): int
    {
        $promoted = [];
        DB::transaction(function () use ($class, &$promoted) {
            $class = EventClass::whereKey($class->id)->lockForUpdate()->firstOrFail();
            $free = $class->freeSpots();
            if ($free <= 0) {
                return;
            }
            $next = Registration::where('event_class_id', $class->id)->where('status', S::ListaDeEspera->value)
                ->orderBy('waitlisted_at')->orderBy('id')->limit($free)->get();
            foreach ($next as $reg) {
                $promoted[] = $this->transitioner->transition($reg, S::Aprobado, 'promocion_automatica', null, null, [
                    'approved_at' => now(),
                ], 'Sistema (lista de espera)');
            }
        });
        foreach ($promoted as $reg) {
            $this->notifier->send($reg, 'promoted');
        }

        return count($promoted);
    }

    /** Revisa todas las clases (tarea programada / red de seguridad). */
    public function promoteAll(): int
    {
        $total = 0;
        EventClass::whereIn('id', Registration::where('status', S::ListaDeEspera->value)->select('event_class_id'))
            ->each(function (EventClass $c) use (&$total) {
                $total += $this->promoteWaitlist($c);
            });

        return $total;
    }

    /** Rechaza por vencimiento a quienes no reenviaron a tiempo. Devuelve cuántos. */
    public function expireResubmissions(): int
    {
        $count = 0;
        Registration::with('event')->where('status', S::FaltaInformacion->value)->each(function (Registration $r) use (&$count) {
            $expired = ($r->resubmit_expires_at && $r->resubmit_expires_at->isPast()) || $r->event->resubmitDeadlinePassed();
            if (! $expired) {
                return;
            }
            $reason = 'Venció el plazo para enviar la corrección que te pedimos.';
            $r = $this->transitioner->transition($r, S::Rechazado, 'vencimiento', null, $reason, [
                'resubmit_token' => null, 'resubmit_expires_at' => null,
            ], 'Sistema (vencimiento)');
            $this->notifier->send($r, 'rejected', $reason);
            $count++;
        });

        return $count;
    }

    private function ensure(Registration $r, array $allowed, string $verb): void
    {
        if (! in_array($r->status, $allowed, true)) {
            throw new DomainException("No se puede {$verb} un registro en estado «{$r->status->label()}».");
        }
    }

    private function requireReason(?string $reason): string
    {
        $reason = trim((string) $reason);
        if ($reason === '') {
            throw new DomainException('El motivo es obligatorio.');
        }

        return Str::limit($reason, 1000, '');
    }
}
