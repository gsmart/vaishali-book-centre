<?php

namespace App\Enums;

enum Role: string
{
    /** Main administrator (the business owner). */
    case Admin = 'admin';

    /** Independent designer who submits designs for review. */
    case Designer = 'designer';

    /** Jewellery box administrator: box catalogue and enquiries only. */
    case BoxManager = 'box_manager';

    /** Jeweller / customer who browses and (later) buys designs. */
    case Jeweller = 'jeweller';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Owner (main admin)',
            self::Designer => 'Designer',
            self::BoxManager => 'Box manager',
            self::Jeweller => 'Jeweller',
        };
    }

    /**
     * Roles a visitor may choose when registering.
     * Admin and box manager accounts are created by the owner only.
     *
     * @return array<int, self>
     */
    public static function selfRegistrable(): array
    {
        return [self::Jeweller, self::Designer];
    }
}
