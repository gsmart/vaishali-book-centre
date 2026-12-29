<?php

namespace App\Support;

use App\Enums\PaymentDriver;
use App\Models\User;

/** How customers pay. The owner changes it in Admin > Payments. */
class PaymentSettings
{
    public function __construct(private readonly Settings $settings) {}

    public function driver(): PaymentDriver
    {
        return PaymentDriver::tryFrom((string) $this->settings->get('payments.driver')) ?? PaymentDriver::Manual;
    }

    /** On the live site nobody but the team can get anything with pretend money. */
    public function driverFor(User $user): PaymentDriver
    {
        $driver = $this->driver();

        return $driver->isTest() && app()->isProduction() && ! $user->isTeam() ? PaymentDriver::Manual : $driver;
    }

    /** What the customer reads when paying VBC directly. */
    public function instructions(): ?string
    {
        return $this->settings->get('payments.instructions') ?: null;
    }

    public function save(PaymentDriver $driver, ?string $instructions): void
    {
        $this->settings->set('payments.driver', $driver->value);
        $this->settings->set('payments.instructions', (string) $instructions);
    }
}
