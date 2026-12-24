<?php

namespace Database\Factories;

use App\Models\Catalogue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Catalogue>
 */
class CatalogueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'VBC-C-'.fake()->unique()->numberBetween(1000, 99999),
            'title' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(12),
            'specifications' => "Pages: 120\nSize: A4",
            'price_paise' => 150000,
        ];
    }
}
