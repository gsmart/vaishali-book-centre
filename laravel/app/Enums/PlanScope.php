<?php

namespace App\Enums;

/** What an access plan opens. */
enum PlanScope: string
{
    case Collection = 'collection';
    case Library = 'library';
    case Vault = 'vault';

    public function label(): string
    {
        return match ($this) {
            self::Collection => 'One collection of digital catalogues',
            self::Library => 'All digital catalogues',
            self::Vault => 'Members-only designs in the Design Vault',
        };
    }
}
