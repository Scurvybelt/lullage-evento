<?php

namespace App\Services\Verification\Checks;

use App\Enums\CheckStatus;
use App\Models\TicketSubmission;
use App\Services\Verification\CheckResult;
use App\Services\Verification\TicketCheck;
use App\Services\Verification\TicketReader;

/** Filtro 4 (opcional): compara folio y total leídos por OCR con lo capturado. Nunca rechaza sola. */
class CoherenceCheck implements TicketCheck
{
    public function __construct(private TicketReader $reader) {}

    public function run(TicketSubmission $s): CheckResult
    {
        $label = 'Coherencia con la imagen (OCR)';
        $text = $this->reader->read($s);
        if ($text === null || trim($text) === '') {
            return new CheckResult('coherence', $label, CheckStatus::Skipped, 'Lectura automática no disponible en este servidor.');
        }

        $problems = [];
        $flat = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $text));
        if ($s->folio_normalized !== '' && ! str_contains($flat, $s->folio_normalized)) {
            $problems[] = "No se encontró el folio «{$s->folio}» en el texto de la imagen.";
        }
        if (! self::textContainsAmount($text, (float) $s->total)) {
            $problems[] = 'No se encontró el total $'.number_format((float) $s->total, 2).' en el texto de la imagen.';
        }

        return $problems
            ? new CheckResult('coherence', $label, CheckStatus::Review, implode(' ', $problems))
            : new CheckResult('coherence', $label, CheckStatus::Pass, 'El folio y el total coinciden con el texto leído.');
    }

    public static function textContainsAmount(string $text, float $amount): bool
    {
        if (preg_match_all('/\d[\d,]*\.\d{2}|\d[\d,]*/', $text, $m)) {
            foreach ($m[0] as $found) {
                if (abs((float) str_replace(',', '', $found) - $amount) < 0.01) {
                    return true;
                }
            }
        }

        return false;
    }
}
