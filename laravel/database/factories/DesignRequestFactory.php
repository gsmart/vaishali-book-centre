<?php

namespace Database\Factories;

use App\Enums\LicenceType;
use App\Enums\RequestStatus;
use App\Models\DesignRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DesignRequest>
 */
class DesignRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '98200 12345',
            'email' => fake()->safeEmail(),
            'quantity' => 1,
            'brief' => fake()->sentence(12),
        ];
    }

    /** A price of ₹10,000 with half in advance, 10% commission and two rounds of changes. */
    public function quoted(): static
    {
        return $this->state(fn () => [
            'status' => RequestStatus::Quoted, 'quoted_at' => now(), 'valid_until' => now()->addDays(7)->toDateString(),
            'price_paise' => 1000000, 'advance_percent' => 50, 'commission_percent' => 10, 'days' => 10, 'revisions' => 2,
            'licence' => LicenceType::Exclusive, 'scope' => 'One necklace', 'deliverables' => 'STL and JPG',
        ]);
    }

    /** With a quote and a designer, in this status. */
    public function at(RequestStatus $status): static
    {
        return $this->quoted()->assigned()->state(fn () => ['status' => $status, 'accepted_at' => now(), 'accepted_name' => 'Asha']);
    }

    public function assigned(?User $designer = null): static
    {
        return $this->state(fn () => [
            'designer_id' => ($designer ?? User::factory()->approvedDesigner()->create())->designerProfile()->firstOrFail()->id,
            'designer_brief' => 'Make a light necklace',
        ]);
    }
}
