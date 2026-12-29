<?php

namespace Database\Factories;

use App\Enums\Permission;
use App\Enums\ProfileStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::Jeweller,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin]);
    }

    public function designer(): static
    {
        return $this->state(fn () => ['role' => Role::Designer]);
    }

    /** A designer with a profile that is on the site. */
    public function approvedDesigner(): static
    {
        return $this->designer()->afterCreating(function (User $user) {
            $profile = $user->designerProfile()->first()->fill(DesignerProfileFactory::content());
            $profile->forceFill([
                'status' => ProfileStatus::Approved, 'consented_at' => now(),
                'published' => $profile->content(), 'published_at' => now(),
            ])->save();
        });
    }

    public function staff(Permission ...$permissions): static
    {
        return $this->state(fn () => ['role' => Role::Staff, 'permissions' => $permissions]);
    }

    public function boxManager(): static
    {
        return $this->staff(Permission::Boxes, Permission::Enquiries);
    }

    public function jeweller(): static
    {
        return $this->state(fn () => ['role' => Role::Jeweller]);
    }
}
