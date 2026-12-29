<?php

namespace Database\Factories;

use App\Models\Box;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Box>
 */
class BoxFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory()->box(),
            'code' => 'VBC-B-'.fake()->unique()->numberBetween(1000, 99999),
            'name' => ucfirst(fake()->words(3, true)).' box',
            'description' => fake()->sentence(12),
            'material' => fake()->randomElement(['Velvet', 'Leatherette', 'Wood', 'Rigid board']),
            'sizes' => 'Small, Medium, Large',
            'colours' => 'Maroon, Navy, Black',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
