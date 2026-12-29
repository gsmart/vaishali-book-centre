<?php

namespace App\Enums;

enum FeatureMode: string
{
    case Off = 'off';
    case Soon = 'soon';
    case Test = 'test';
    case Live = 'live';

    public function label(): string
    {
        return match ($this) {
            self::Off => 'Off',
            self::Soon => 'Coming soon',
            self::Test => 'Test (team only)',
            self::Live => 'Live',
        };
    }
}
