<?php

namespace App\Enums;

/** The four kinds of account. Memberships and passes are not roles: they are access a customer buys. */
enum Role: string
{
    /** The business owner. Can do everything. */
    case Admin = 'admin';

    /** VBC team member. Sees only the areas the owner ticks (App\Enums\Permission). */
    case Staff = 'staff';

    /** Independent designer who submits designs for review. */
    case Designer = 'designer';

    /** Customer who browses, sends requests and buys. */
    case Jeweller = 'jeweller';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Owner',
            self::Staff => 'Staff',
            self::Designer => 'Designer',
            self::Jeweller => 'Jeweller',
        };
    }

    /** Which list in the admin panel the account is in: customers, designers or team. */
    public function group(): string
    {
        return match ($this) {
            self::Admin, self::Staff => 'team',
            self::Designer => 'designers',
            self::Jeweller => 'customers',
        };
    }

    /** @return array<int, self> */
    public static function inGroup(string $group): array
    {
        return array_values(array_filter(self::cases(), fn (self $role) => $role->group() === $group));
    }

    /**
     * Roles a visitor may choose when registering now. Empty while registration is closed.
     * Owner and staff accounts are only ever created in the admin panel.
     *
     * @return array<int, self>
     */
    public static function selfRegistrable(): array
    {
        return array_values(array_filter([
            Feature::Registration->isOpen() ? self::Jeweller : null,
            Feature::DesignerRegistration->isOpen() ? self::Designer : null,
        ]));
    }
}
