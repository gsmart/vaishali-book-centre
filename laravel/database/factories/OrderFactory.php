<?php

namespace Database\Factories;

use App\Enums\PaymentDriver;
use App\Models\DigitalTitle;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An unpaid order. Use App\Services\Orders for one with a payment and access.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'item_type' => 'digital_title',
            'item_id' => DigitalTitle::factory(),
            'item_name' => 'Test title',
            'months' => 12,
            'amount_paise' => 250000,
            'driver' => PaymentDriver::Manual,
        ];
    }

    public function simulator(): static
    {
        return $this->state(['driver' => PaymentDriver::Simulator, 'is_test' => true]);
    }
}
