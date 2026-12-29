<?php

namespace App\Enums;

/** Where an order stands. App\Services\Orders makes every change. */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Failed = 'failed';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for payment',
            self::Failed => 'Payment failed',
            self::Paid => 'Paid',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }

    public function canBePaid(): bool
    {
        return in_array($this, [self::Pending, self::Failed], true);
    }
}
