<?php

namespace App\Services\Verification;

use App\Enums\CheckStatus;
use App\Models\TicketSubmission;

/**
 * Ejecuta todos los filtros y guarda el resultado. Los filtros SOLO informan:
 * la decisión siempre es del administrador.
 */
class TicketVerifier
{
    /** @param  iterable<TicketCheck>  $checks */
    public function __construct(private iterable $checks) {}

    /** @return array<int,array> */
    public function verify(TicketSubmission $submission): array
    {
        $submission->loadMissing('registration.event');
        $results = [];
        foreach ($this->checks as $check) {
            try {
                $results[] = $check->run($submission)->toArray();
            } catch (\Throwable $e) {
                $results[] = (new CheckResult(class_basename($check), class_basename($check), CheckStatus::Review,
                    'No se pudo ejecutar este filtro; revisa manualmente.'))->toArray();
                report($e);
            }
        }
        $submission->forceFill(['checks' => $results])->save();

        return $results;
    }
}
