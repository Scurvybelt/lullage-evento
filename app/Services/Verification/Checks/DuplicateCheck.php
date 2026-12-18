<?php

namespace App\Services\Verification\Checks;

use App\Enums\CheckStatus;
use App\Models\TicketSubmission;
use App\Services\Verification\CheckResult;
use App\Services\Verification\TicketCheck;
use App\Support\PerceptualHash;

/** Filtro 1: el ticket no debe estar repetido (archivo, imagen parecida o folio+tienda+fecha). */
class DuplicateCheck implements TicketCheck
{
    public function run(TicketSubmission $s): CheckResult
    {
        $label = 'No repetido';
        $others = TicketSubmission::query()->where('registration_id', '!=', $s->registration_id);

        // 1. Mismo archivo exacto
        $sameFile = (clone $others)->where('sha256', $s->sha256)->orderBy('id')->first();
        if ($sameFile) {
            return new CheckResult('duplicate', $label, CheckStatus::Fail,
                'El archivo es idéntico al de otro registro.', $sameFile->registration_id);
        }

        // 2. Mismo folio + tienda + fecha
        $sameTicket = (clone $others)
            ->where('folio_normalized', $s->folio_normalized)
            ->where('store_normalized', $s->store_normalized)
            ->whereDate('purchase_date', $s->purchase_date)
            ->orderBy('id')->first();
        if ($sameTicket) {
            return new CheckResult('duplicate', $label, CheckStatus::Fail,
                'El folio, la tienda y la fecha ya fueron registrados por otra persona.', $sameTicket->registration_id);
        }

        // 3. Imagen perceptualmente igual (recompresión o recorte)
        $max = (int) config('tickets.phash_fail_max');
        $reviewMax = (int) config('tickets.phash_review_max');
        $best = null;
        $bestDistance = PHP_INT_MAX;
        foreach ((clone $others)->select('id', 'registration_id', 'phash')->cursor() as $o) {
            if (strlen($o->phash) !== strlen($s->phash)) {
                continue;
            }
            $d = PerceptualHash::bestDistance($s->phash, $o->phash);
            if ($d < $bestDistance) {
                $bestDistance = $d;
                $best = $o;
            }
        }
        if ($best && $bestDistance <= $max) {
            return new CheckResult('duplicate', $label, CheckStatus::Fail,
                "La imagen es casi idéntica a la de otro registro (distancia {$bestDistance}/1024): misma foto recortada o recomprimida.",
                $best->registration_id);
        }

        $similar = $best && $bestDistance <= $reviewMax ? $best : null;

        // 4. Mismo archivo que un envío anterior de la misma persona
        $own = TicketSubmission::query()
            ->where('registration_id', $s->registration_id)->where('id', '<', $s->id ?? PHP_INT_MAX)
            ->where('sha256', $s->sha256)->exists();
        if ($own) {
            return new CheckResult('duplicate', $label, CheckStatus::Review,
                'Es el mismo archivo que la persona ya había enviado antes (no corrigió la foto).');
        }

        if ($similar) {
            return new CheckResult('duplicate', $label, CheckStatus::Review,
                "La imagen se parece a la de otro registro (distancia {$bestDistance}/1024). Compárala manualmente.", $similar->registration_id);
        }

        return new CheckResult('duplicate', $label, CheckStatus::Pass, 'No coincide con ningún otro registro.');
    }
}
