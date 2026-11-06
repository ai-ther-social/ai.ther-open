<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Plan\Slug;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            Slug::Anjo->value => [
                'name' => 'Anjo',
                'stripe_monthly_price_id' => env('STRIPE_ANJO_MONTHLY'),
                'stripe_yearly_price_id' => env('STRIPE_ANJO_YEARLY'),
                'monthly_price_cents' => 3900,
                'workspace_limit' => 1,
                'editor_limit' => 2,
                'viewer_limit' => null,
                'monthly_content_limit' => 150,
                'monthly_credits_limit' => 2500,
                'monthly_publication_credits_limit' => 50,
                'is_recommended' => false,
                'sort' => 1,
            ],
            Slug::Querubim->value => [
                'name' => 'Querubim',
                'stripe_monthly_price_id' => env('STRIPE_QUERUBIM_MONTHLY'),
                'stripe_yearly_price_id' => env('STRIPE_QUERUBIM_YEARLY'),                'monthly_price_cents' => 8900,
                'workspace_limit' => 3,
                'editor_limit' => 5,
                'viewer_limit' => null,
                'monthly_content_limit' => 600,
                'monthly_credits_limit' => 6000,
                'monthly_publication_credits_limit' => 150,
                'is_recommended' => true,
                'sort' => 2,
            ],
            Slug::Serafim->value => [
                'name' => 'Serafim',
                'stripe_monthly_price_id' => env('STRIPE_SERAFIM_MONTHLY'),
                'stripe_yearly_price_id' => env('STRIPE_SERAFIM_YEARLY'),
                'monthly_price_cents' => 17900,
                'workspace_limit' => 10,
                'editor_limit' => 15,
                'viewer_limit' => null,
                'monthly_content_limit' => 1500,
                'monthly_credits_limit' => 10000,
                'monthly_publication_credits_limit' => 300,
                'is_recommended' => false,
                'sort' => 3,
            ],
        ];
        $defaultAnnualDiscountPercent = 16.67;

        foreach ($plans as $slug => $attributes) {
            $plan = Plan::query()->firstOrNew(['slug' => $slug]);

            // The discount is admin-editable, so keep the stored value on
            // re-seed and always derive the price from it and the monthly price.
            $annualDiscountPercent = (float) ($plan->annual_discount_percent ?? $defaultAnnualDiscountPercent);

            $plan->fill([
                ...$attributes,
                'annual_discount_percent' => $annualDiscountPercent,
                'annual_price_cents' => Plan::annualPriceCentsFor(
                    $attributes['monthly_price_cents'],
                    $annualDiscountPercent,
                ),
                'is_archived' => false,
            ]);
            $plan->save();
        }

        Plan::where('slug', Slug::Workspace)->update(['is_archived' => true]);
    }
}
