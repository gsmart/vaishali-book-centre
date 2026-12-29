<?php

namespace App\Contracts;

/** Something an order can be for. It opens access for a number of months. */
interface Sellable
{
    public function saleName(): string;

    public function isForSale(): bool;
}
