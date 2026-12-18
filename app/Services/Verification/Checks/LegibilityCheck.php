<?php

namespace App\Services\Verification\Checks;

use App\Enums\CheckStatus;
use App\Models\TicketSubmission;
use App\Services\Verification\CheckResult;
use App\Services\Verification\TicketCheck;

/** Filtro 3: imagen legible (formato, resolución, tamaño y desenfoque). */
class LegibilityCheck implements TicketCheck
{
    public function run(TicketSubmission $s): CheckResult
    {
        $problems = [];
        $status = CheckStatus::Pass;
        $raise = function (CheckStatus $to, string $msg) use (&$status, &$problems) {
            $problems[] = $msg;
            $status = CheckResult::worst($status, $to);
        };

        if (! in_array($s->mime, config('tickets.mimes'), true)) {
            $raise(CheckStatus::Fail, "Formato no permitido ({$s->mime}).");
        }
        if ($s->width < config('tickets.min_width') || $s->height < config('tickets.min_height')) {
            $raise(CheckStatus::Fail, "Resolución baja ({$s->width}×{$s->height}; mínimo ".config('tickets.min_width').'×'.config('tickets.min_height').').');
        }
        if ($s->file_size < config('tickets.min_file_kb') * 1024) {
            $raise(CheckStatus::Review, 'El archivo pesa muy poco; puede estar sobrecomprimido.');
        }
        if ($s->blur_score !== null) {
            if ($s->blur_score < config('tickets.blur_fail_below')) {
                $raise(CheckStatus::Fail, "Imagen muy borrosa (nitidez {$s->blur_score}).");
            } elseif ($s->blur_score < config('tickets.blur_review_below')) {
                $raise(CheckStatus::Review, "Imagen algo borrosa (nitidez {$s->blur_score}).");
            }
        }

        return new CheckResult('legibility', 'Imagen legible', $status,
            $problems ? implode(' ', $problems) : "Resolución {$s->width}×{$s->height} y nitidez {$s->blur_score} adecuadas.");
    }
}
