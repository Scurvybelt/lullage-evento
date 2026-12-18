<?php

namespace App\Services\Verification\Checks;

use App\Enums\CheckStatus;
use App\Models\TicketSubmission;
use App\Services\Verification\CheckResult;
use App\Services\Verification\TicketCheck;

/** Filtro 2: el total capturado debe ser mayor o igual al mínimo del evento. */
class MinAmountCheck implements TicketCheck
{
    public function run(TicketSubmission $s): CheckResult
    {
        $min = (float) $s->registration->event->min_amount;
        $total = (float) $s->total;
        $fmt = fn (float $v) => '$'.number_format($v, 2);

        return $total + 0.001 >= $min
            ? new CheckResult('min_amount', 'Monto mínimo', CheckStatus::Pass, 'Total capturado '.$fmt($total).' (mínimo '.$fmt($min).').')
            : new CheckResult('min_amount', 'Monto mínimo', CheckStatus::Fail, 'Total capturado '.$fmt($total).' es menor al mínimo de '.$fmt($min).'.');
    }
}
