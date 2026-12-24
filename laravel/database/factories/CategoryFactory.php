<?php

namespace Database\Factories;

use App\Enums\CategoryType;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => CategoryType::Design,
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function design(): static
    {
        return $this->state(fn () => ['type' => CategoryType::Design]);
    }

    public function box(): static
    {
        return $this->state(fn () => ['type' => CategoryType::Box]);
    }
}
