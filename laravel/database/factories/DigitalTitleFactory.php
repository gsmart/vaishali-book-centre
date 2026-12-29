<?php

namespace Database\Factories;

use App\Models\DigitalTitle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * On the site with ten pages and two preview pages, unless a state changes it.
 *
 * @extends Factory<DigitalTitle>
 */
class DigitalTitleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => ucfirst(fake()->unique()->words(3, true)),
            'price_paise' => 250000,
            'months' => 12,
            'preview_pages' => '1-2',
            'rights_cleared_at' => now(),
            'rights_note' => 'Permission of the publisher',
            'is_active' => true,
            'page_folder' => 'titles/test/'.fake()->unique()->lexify('????????'),
            'pages_total' => 10,
            'pages_ready' => 10,
        ];
    }

    public function free(): static
    {
        return $this->state(['is_free' => true, 'price_paise' => 0]);
    }
}
