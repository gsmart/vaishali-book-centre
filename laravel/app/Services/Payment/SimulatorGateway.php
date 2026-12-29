<?php

namespace App\Services\Payment;

use App\Models\Order;

/** A pretend payment page, to test every result before a real provider is connected. */
class SimulatorGateway implements PaymentGateway
{
    public function url(Order $order): string
    {
        return route('account.orders.simulator', $order);
    }
}
