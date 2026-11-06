<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Plan\Slug;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => Slug::Anjo,
            'name' => 'Anjo',
            'stripe_monthly_price_id' => null,
            'stripe_yearly_price_id' => null,
            'monthly_price_cents' => 3900,
            'annual_price_cents' => Plan::annualPriceCentsFor(3900, 16.67),
            'annual_discount_percent' => 16.67,
            'workspace_limit' => 1,
            'editor_limit' => 2,
            'viewer_limit' => null,
            'monthly_content_limit' => 150,
            'monthly_credits_limit' => 2500,
            'monthly_publication_credits_limit' => 50,
            'is_recommended' => false,
            'sort' => 0,
            'is_archived' => false,
        ];
    }

    /**
     * A plan without limits, for tests that only care about the plan's identity.
     */
    public function unlimited(): static
    {
        // The columns are NOT NULL, so "unlimited" is a number high enough
        // that no test fixture ever reaches it.
        return $this->state(fn (array $attributes): array => [
            'workspace_limit' => 1000,
            'editor_limit' => 1000,
            'viewer_limit' => null,
            'monthly_content_limit' => 1000000,
            'monthly_credits_limit' => 1000000,
            'monthly_publication_credits_limit' => 1000000,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_archived' => true,
        ]);
    }
}
