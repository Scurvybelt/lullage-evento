<?php

namespace App\Enums;

enum CheckStatus: string
{
    case Pass = 'pass';
    case Review = 'review';
    case Fail = 'fail';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Pass => 'Pasa',
            self::Review => 'Revisar',
            self::Fail => 'Falla',
            self::Skipped => 'No disponible',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pass => 'bg-emerald-100 text-emerald-900',
            self::Review => 'bg-amber-100 text-amber-900',
            self::Fail => 'bg-red-100 text-red-900',
            self::Skipped => 'bg-stone-200 text-stone-600',
        };
    }
}
