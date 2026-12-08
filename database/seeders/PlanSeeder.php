<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Plan\Slug;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /** Annual billing charges 10 of 12 months (2 months free). */
    private const DEFAULT_ANNUAL_DISCOUNT_PERCENT = 16.67;

    public function run(): void
    {
        $plans = [
            Slug::Anjo->value => [
                'name' => 'Anjo',
                'stripe_monthly_price_id' => env('STRIPE_ANJO_MONTHLY'),
                'stripe_yearly_price_id' => env('STRIPE_ANJO_YEARLY'),
                'monthly_price_cents' => 3900,
                'workspace_limit' => 1,
                'is_recommended' => false,
                'sort' => 1,
            ],
            Slug::Querubim->value => [
                'name' => 'Querubim',
                'stripe_monthly_price_id' => env('STRIPE_QUERUBIM_MONTHLY'),
                'stripe_yearly_price_id' => env('STRIPE_QUERUBIM_YEARLY'),
                'monthly_price_cents' => 8900,
                'workspace_limit' => 3,
                'is_recommended' => true,
                'sort' => 2,
            ],
            Slug::Serafim->value => [
                'name' => 'Serafim',
                'stripe_monthly_price_id' => env('STRIPE_SERAFIM_MONTHLY'),
                'stripe_yearly_price_id' => env('STRIPE_SERAFIM_YEARLY'),
                'monthly_price_cents' => 17900,
                'workspace_limit' => 10,
                'is_recommended' => false,
                'sort' => 3,
            ],
        ];

        foreach ($plans as $slug => $attributes) {
            $plan = Plan::query()->firstOrNew(['slug' => $slug]);

            // Keep an annual discount edited by hand; derive the price from it.
            $discount = (float) ($plan->annual_discount_percent ?? self::DEFAULT_ANNUAL_DISCOUNT_PERCENT);

            $plan->fill([
                ...$attributes,
                'annual_discount_percent' => $discount,
                'annual_price_cents' => Plan::annualPriceCentsFor($attributes['monthly_price_cents'], $discount),
                'is_archived' => false,
            ])->save();
        }

        // Upstream plans stay as archived rows: accounts and tests still point at them.
        $upstream = [
            Slug::Socials->value => ['name' => 'Socials', 'workspace_limit' => 1, 'sort' => 10, 'stripe_monthly_price_id' => env('STRIPE_SOCIALS_MONTHLY'), 'stripe_yearly_price_id' => env('STRIPE_SOCIALS_YEARLY')],
            Slug::Workspaces->value => ['name' => 'Workspaces', 'workspace_limit' => null, 'sort' => 11, 'stripe_monthly_price_id' => env('STRIPE_WORKSPACES_MONTHLY'), 'stripe_yearly_price_id' => env('STRIPE_WORKSPACES_YEARLY')],
            Slug::Workspace->value => ['name' => 'Workspace', 'workspace_limit' => 1, 'sort' => 12, 'stripe_monthly_price_id' => env('STRIPE_WORKSPACE_MONTHLY'), 'stripe_yearly_price_id' => env('STRIPE_WORKSPACE_YEARLY')],
        ];

        foreach ($upstream as $slug => $attributes) {
            Plan::updateOrCreate(['slug' => $slug], [...$attributes, 'is_archived' => true]);
        }
    }
}
