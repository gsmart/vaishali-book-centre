<?php

namespace Database\Factories;

use App\Models\DesignerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Saving a designer account already creates its profile, so use User::factory()->designer() or
 * ->approvedDesigner() for a stored one and this factory's content() for the text.
 *
 * @extends Factory<DesignerProfile>
 */
class DesignerProfileFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory()] + self::content();
    }

    /** @return array<string, mixed> a complete profile */
    public static function content(): array
    {
        return [
            'specialisation' => 'Bridal necklaces',
            'about' => fake()->sentence(15),
            'experience_years' => fake()->numberBetween(2, 30),
            'skills' => ['cad'],
            'styles' => ['bridal'],
            'jewellery_types' => [],
            'portfolio' => ['theme/media/product/jewellery01.webp'],
        ];
    }
}
