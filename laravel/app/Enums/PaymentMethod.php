<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Upi = 'upi';
    case Bank = 'bank';
    case Cash = 'cash';
    case Cheque = 'cheque';
    case Other = 'other';
    case Simulator = 'simulator';

    public function label(): string
    {
        return match ($this) {
            self::Upi => 'UPI',
            self::Bank => 'Bank transfer',
            self::Cash => 'Cash',
            self::Cheque => 'Cheque',
            self::Other => 'Other',
            self::Simulator => 'Simulator (no money)',
        };
    }

    /** @return array<int, self> what the team can choose; the simulator writes its own payments */
    public static function choices(): array
    {
        return array_values(array_filter(self::cases(), fn (self $method) => $method !== self::Simulator));
    }
}
