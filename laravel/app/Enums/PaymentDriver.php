<?php

namespace App\Enums;

use App\Services\Payment\ManualGateway;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\SimulatorGateway;

/** Ways to take payment for an order. For Razorpay: add a case and a class that implements PaymentGateway. */
enum PaymentDriver: string
{
    case Manual = 'manual';
    case Simulator = 'simulator';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Pay VBC directly',
            self::Simulator => 'Payment simulator (no money moves)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Manual => 'The customer sees how to pay. The team marks the order as paid, which opens the access.',
            self::Simulator => 'Shows a pretend payment page with success, failure and cancel. Orders are marked as tests. On the live site only the team gets it; customers pay VBC directly.',
        };
    }

    /** Money is not real, so the order is a test. */
    public function isTest(): bool
    {
        return $this === self::Simulator;
    }

    public function gateway(): PaymentGateway
    {
        return app(match ($this) {
            self::Manual => ManualGateway::class,
            self::Simulator => SimulatorGateway::class,
        });
    }
}
