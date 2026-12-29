<?php

namespace App\Enums;

enum AccountStatus: string
{
    case Active = 'active';

    /** Cannot log in. Everything they made is kept. */
    case Suspended = 'suspended';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public static function suspendedMessage(): string
    {
        return 'This account is suspended. Please call '.config('vbc.phone').'.';
    }
}
