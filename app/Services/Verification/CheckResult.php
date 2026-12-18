<?php

namespace App\Services\Verification;

use App\Enums\CheckStatus;

final class CheckResult
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly CheckStatus $status,
        public readonly string $detail,
        public readonly ?int $relatedRegistrationId = null,
    ) {}

    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'status' => $this->status->value,
            'detail' => $this->detail,
            'related_registration_id' => $this->relatedRegistrationId,
        ];
    }

    public static function worst(CheckStatus ...$statuses): CheckStatus
    {
        $rank = ['fail' => 3, 'review' => 2, 'pass' => 1, 'skipped' => 0];
        $worst = CheckStatus::Skipped;
        foreach ($statuses as $s) {
            if ($rank[$s->value] > $rank[$worst->value]) {
                $worst = $s;
            }
        }

        return $worst;
    }
}
