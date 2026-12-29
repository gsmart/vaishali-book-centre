<?php

namespace App\Services\Payment;

use App\Models\Order;

/**
 * One way to pay. A real provider sends the customer to its own page and, when the server has checked
 * the result with the provider, calls Orders::markPaid() or Orders::markFailed().
 */
interface PaymentGateway
{
    /** The page where the customer pays this order. */
    public function url(Order $order): string;
}
