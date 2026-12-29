<?php

namespace App\Services\Payment;

use App\Models\Order;

/** The order page says how to pay VBC; the team marks the order as paid. */
class ManualGateway implements PaymentGateway
{
    public function url(Order $order): string
    {
        return route('account.orders.show', $order);
    }
}
