<?php

namespace App\Support;

/** Amounts are stored in paise. */
class Money
{
    public static function format(int $paise): string
    {
        return ($paise < 0 ? '-' : '').'₹'.number_format(abs($paise) / 100, $paise % 100 === 0 ? 0 : 2);
    }

    public static function percent(int $paise, int $percent): int
    {
        return (int) round($paise * $percent / 100);
    }
}
