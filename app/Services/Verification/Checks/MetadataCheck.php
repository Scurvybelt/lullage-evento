<?php

namespace App\Services\Verification\Checks;

use App\Enums\CheckStatus;
use App\Models\TicketSubmission;
use App\Services\Verification\CheckResult;
use App\Services\Verification\TicketCheck;
use Carbon\Carbon;

/** Filtro 5: metadatos EXIF (software de edición, fecha incongruente). Solo informa. */
class MetadataCheck implements TicketCheck
{
    public function run(TicketSubmission $s): CheckResult
    {
        $label = 'Metadatos (EXIF)';
        $exif = $s->exif ?? [];
        if (empty($exif['has_exif'])) {
            return new CheckResult('metadata', $label, CheckStatus::Skipped,
                'La imagen no trae metadatos (común en capturas de pantalla o fotos enviadas por mensajería).');
        }

        $problems = [];
        $software = (string) ($exif['software'] ?? '');
        foreach (config('tickets.exif_editing_software') as $needle) {
            if ($software !== '' && stripos($software, $needle) !== false) {
                $problems[] = "Fue procesada con software de edición ({$software}).";
                break;
            }
        }

        if (! empty($exif['datetime_original'])) {
            try {
                $taken = Carbon::parse($exif['datetime_original']);
                $sent = $s->created_at ?? now();
                if ($taken->gt($sent->copy()->addDay())) {
                    $problems[] = 'La fecha de la foto ('.$taken->format('d/m/Y H:i').') es posterior al envío.';
                }
                if ($taken->lt($s->purchase_date->copy()->startOfDay())) {
                    $problems[] = 'La foto es anterior a la fecha de compra declarada ('.$s->purchase_date->format('d/m/Y').').';
                }
                if ($taken->lt($sent->copy()->subDays(config('tickets.exif_max_age_days')))) {
                    $problems[] = 'La foto se tomó hace más de '.config('tickets.exif_max_age_days').' días.';
                }
            } catch (\Throwable) {
                $problems[] = 'La fecha de los metadatos no es válida.';
            }
        }

        return $problems
            ? new CheckResult('metadata', $label, CheckStatus::Review, implode(' ', $problems))
            : new CheckResult('metadata', $label, CheckStatus::Pass, 'Metadatos coherentes'.($exif['model'] ?? null ? ' (cámara: '.$exif['model'].')' : '').'.');
    }
}
