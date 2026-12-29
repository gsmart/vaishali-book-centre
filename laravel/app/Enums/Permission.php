<?php

namespace App\Enums;

/** Areas of the admin panel the owner can open for a staff account. The owner always has all of them. */
enum Permission: string
{
    case Enquiries = 'enquiries';
    case Requests = 'requests';
    case Designs = 'designs';
    case Catalogues = 'catalogues';
    case Boxes = 'boxes';
    case Website = 'website';
    case People = 'people';

    public function label(): string
    {
        return match ($this) {
            self::Enquiries => 'Enquiries',
            self::Requests => 'Design requests: customers, quotes, payments and delivery',
            self::Designs => 'Designers and designs: edit, approve and reject',
            self::Catalogues => 'Catalogue and design types',
            self::Boxes => 'Boxes and box categories',
            self::Website => 'Trending products and reviews',
            self::People => 'Customer and designer accounts',
        };
    }
}
