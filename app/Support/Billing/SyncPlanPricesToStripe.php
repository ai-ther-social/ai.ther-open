<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Models\Plan;
use Stripe\StripeClient;
use Throwable;

class SyncPlanPricesToStripe
{
    public function __construct(
        private readonly StripeClientFactory $stripeFactory,
    ) {}

    public function isConfigured(): bool
    {
        return $this->stripeFactory->isConfigured();
    }

    public function needsSync(Plan $plan, int $newMonthlyPriceCents, int $newAnnualPriceCents): bool
    {
        $monthlyChanged = $newMonthlyPriceCents !== $plan->monthly_price_cents && $newMonthlyPriceCents > 0;
        $annualChanged = $newAnnualPriceCents !== $plan->annual_price_cents && $newAnnualPriceCents > 0;

        return $monthlyChanged || $annualChanged;
    }

    /**
     * Create immutable Stripe prices for changed intervals and best-effort
     * archive the replaced prices. Existing subscribers keep their old price.
     *
     * @return array{stripe_monthly_price_id?: string, stripe_yearly_price_id?: string}
     */
    public function sync(Plan $plan, int $newMonthlyPriceCents, int $newAnnualPriceCents): array
    {
        $monthlyChanged = $newMonthlyPriceCents !== $plan->monthly_price_cents && $newMonthlyPriceCents > 0;
        $annualChanged = $newAnnualPriceCents !== $plan->annual_price_cents && $newAnnualPriceCents > 0;

        if (! $monthlyChanged && ! $annualChanged) {
            return [];
        }

        $stripe = $this->stripeFactory->make();
        $productId = $this->resolveProductId($stripe, $plan);
        $currency = strtolower((string) config('cashier.currency', 'brl'));
        $synced = [];

        if ($monthlyChanged) {
            $oldMonthlyPriceId = $plan->stripe_monthly_price_id;
            $newMonthlyPrice = $stripe->prices->create([
                'product' => $productId,
                'unit_amount' => $newMonthlyPriceCents,
                'currency' => $currency,
                'recurring' => ['interval' => 'month'],
                'metadata' => [
                    'plan_slug' => $plan->slug->value,
                    'plan_id' => (string) $plan->id,
                    'interval' => 'month',
                ],
            ]);

            $synced['stripe_monthly_price_id'] = (string) $newMonthlyPrice->id;
            $this->archivePriceBestEffort($stripe, $oldMonthlyPriceId, $synced['stripe_monthly_price_id']);
        }

        if ($annualChanged) {
            $oldYearlyPriceId = $plan->stripe_yearly_price_id;
            $newYearlyPrice = $stripe->prices->create([
                'product' => $productId,
                'unit_amount' => $newAnnualPriceCents,
                'currency' => $currency,
                'recurring' => ['interval' => 'year'],
                'metadata' => [
                    'plan_slug' => $plan->slug->value,
                    'plan_id' => (string) $plan->id,
                    'interval' => 'year',
                ],
            ]);

            $synced['stripe_yearly_price_id'] = (string) $newYearlyPrice->id;
            $this->archivePriceBestEffort($stripe, $oldYearlyPriceId, $synced['stripe_yearly_price_id']);
        }

        return $synced;
    }

    private function resolveProductId(StripeClient $stripe, Plan $plan): string
    {
        $existingPriceId = filled($plan->stripe_monthly_price_id)
            ? $plan->stripe_monthly_price_id
            : $plan->stripe_yearly_price_id;

        if (filled($existingPriceId)) {
            $existingPrice = $stripe->prices->retrieve($existingPriceId);
            $product = $existingPrice->product;

            if (is_string($product) && $product !== '') {
                return $product;
            }

            if (is_object($product) && isset($product->id) && is_string($product->id) && $product->id !== '') {
                return $product->id;
            }
        }

        $product = $stripe->products->create([
            'name' => $plan->name,
            'metadata' => [
                'plan_slug' => $plan->slug->value,
                'plan_id' => (string) $plan->id,
            ],
        ]);

        return (string) $product->id;
    }

    private function archivePriceBestEffort(StripeClient $stripe, ?string $oldPriceId, string $newPriceId): void
    {
        if (blank($oldPriceId) || $oldPriceId === $newPriceId) {
            return;
        }

        try {
            $stripe->prices->update($oldPriceId, ['active' => false]);
        } catch (Throwable) {
            // Archiving the replaced price is best-effort and must never lose the new price ID.
        }
    }
}
