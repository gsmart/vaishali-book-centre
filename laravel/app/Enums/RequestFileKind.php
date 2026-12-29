<?php

namespace App\Enums;

enum RequestFileKind: string
{
    case Reference = 'reference'; // from the customer
    case Concept = 'concept';     // a small watermarked picture to approve
    case Final = 'final';         // released when the request is delivered

    public function label(): string
    {
        return match ($this) {
            self::Reference => 'Reference',
            self::Concept => 'Design',
            self::Final => 'Final file',
        };
    }
}
