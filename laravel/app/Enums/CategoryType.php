<?php

namespace App\Enums;

enum CategoryType: string
{
    case Design = 'design';
    case Box = 'box';
    case Title = 'title';

    public function label(): string
    {
        return match ($this) {
            self::Design => 'Jewellery designs',
            self::Box => 'Jewellery boxes',
            self::Title => 'Digital collections',
        };
    }
}
