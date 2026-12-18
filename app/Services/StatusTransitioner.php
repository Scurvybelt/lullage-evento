<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Models\User;

/** Único lugar donde cambia el estado de un registro; deja el historial. */
class StatusTransitioner
{
    public function transition(
        Registration $registration,
        RegistrationStatus $to,
        string $action,
        ?User $actor = null,
        ?string $reason = null,
        array $attributes = [],
        string $actorLabel = 'Sistema',
    ): Registration {
        $from = $registration->status;
        $registration->forceFill($attributes + ['status' => $to, 'status_reason' => $reason])->save();
        $registration->histories()->create([
            'user_id' => $actor?->id,
            'actor' => $actor?->name ?? $actorLabel,
            'action' => $action,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'reason' => $reason,
        ]);

        return $registration;
    }
}
