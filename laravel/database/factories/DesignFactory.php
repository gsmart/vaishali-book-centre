<?php

namespace Database\Factories;

use App\Enums\DesignStatus;
use App\Models\Category;
use App\Models\Design;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Design>
 */
class DesignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'designer_id' => User::factory()->approvedDesigner(),
            'category_id' => Category::factory()->design(),
            'code' => 'VBC-D-'.fake()->unique()->numberBetween(1000, 99999),
            'title' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(12),
            'specifications' => "Metal: 22K gold\nWeight: ".fake()->numberBetween(5, 60).' g',
            'price_paise' => fake()->numberBetween(5, 50) * 10000,
            'status' => DesignStatus::Draft,
        ];
    }

    public function status(DesignStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function approved(): static
    {
        return $this->status(DesignStatus::Approved);
    }
}
