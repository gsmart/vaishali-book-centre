<?php

namespace App\Enums;

enum LicenceType: string
{
    case Exclusive = 'exclusive';
    case NonExclusive = 'non_exclusive';

    public function label(): string
    {
        return match ($this) {
            self::Exclusive => 'Exclusive',
            self::NonExclusive => 'Non-exclusive',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Exclusive => 'Only you may use this design.',
            self::NonExclusive => 'The design may also be sold to others.',
        };
    }
}
