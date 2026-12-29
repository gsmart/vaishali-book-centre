<?php

namespace Database\Factories;

use App\Enums\PlanScope;
use App\Models\AccessPlan;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccessPlan>
 */
class AccessPlanFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => ucfirst(fake()->unique()->words(2, true)), 'scope' => PlanScope::Library, 'price_paise' => 1000000, 'months' => 12, 'is_active' => true];
    }

    public function vault(): static
    {
        return $this->state(['scope' => PlanScope::Vault]);
    }

    public function collection(Category $category): static
    {
        return $this->state(['scope' => PlanScope::Collection, 'category_id' => $category->id]);
    }
}
