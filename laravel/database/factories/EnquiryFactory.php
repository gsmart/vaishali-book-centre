<?php

namespace Database\Factories;

use App\Models\Box;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'box_id' => Box::factory(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '98'.fake()->numerify('########'),
            'quantity' => fake()->numberBetween(50, 500),
            'message' => fake()->sentence(),
        ];
    }
}
