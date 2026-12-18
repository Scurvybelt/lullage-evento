<?php

namespace App\Services\Verification\Checks;

use App\Enums\CheckStatus;
use App\Models\TicketSubmission;
use App\Services\Verification\CheckResult;
use App\Services\Verification\SalesLookup;
use App\Services\Verification\TicketCheck;

/** Filtro 6 (opcional): cruce del folio con las ventas reales. */
class SalesCheck implements TicketCheck
{
    public function __construct(private SalesLookup $lookup) {}

    public function run(TicketSubmission $s): CheckResult
    {
        $label = 'Cruce con ventas';
        $event = $s->registration->event;
        if (! $this->lookup->isAvailable($event)) {
            return new CheckResult('sales', $label, CheckStatus::Skipped, 'No hay lista de folios válidos cargada para este evento.');
        }
        $sale = $this->lookup->find($event, $s->folio_normalized);
        if ($sale === null) {
            return new CheckResult('sales', $label, CheckStatus::Fail, "El folio «{$s->folio}» no aparece en las ventas registradas.");
        }
        if ($sale['total'] !== null && abs($sale['total'] - (float) $s->total) > 0.01) {
            return new CheckResult('sales', $label, CheckStatus::Review,
                'El folio existe, pero el total en ventas ($'.number_format($sale['total'], 2).') difiere del capturado ($'.number_format((float) $s->total, 2).').');
        }

        return new CheckResult('sales', $label, CheckStatus::Pass, 'El folio existe en las ventas registradas.');
    }
}
