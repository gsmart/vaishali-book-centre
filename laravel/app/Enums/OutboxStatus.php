<?php

namespace App\Enums;

enum OutboxStatus: string
{
    /** Not sent, because email is off or not set up. */
    case Waiting = 'waiting';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return $this === self::Waiting ? 'Not sent' : ucfirst($this->value);
    }
}
