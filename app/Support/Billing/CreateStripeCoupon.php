<?php

declare(strict_types=1);

namespace App\Support\Billing;

class CreateStripeCoupon
{
    public function __construct(
        private readonly StripeClientFactory $stripeFactory,
    ) {}

    public function isConfigured(): bool
    {
        return $this->stripeFactory->isConfigured();
    }

    /**
     * Create a Stripe coupon and return its ID.
     *
     * @param  array{
     *     discount_type: 'percent'|'amount',
     *     percent_off?: float|int|null,
     *     amount_off_cents?: int|null,
     *     duration: 'once'|'repeating'|'forever',
     *     duration_in_months?: int|null,
     *     name?: string|null,
     *     offer_slug?: string|null,
     * }  $attributes
     */
    public function create(array $attributes): string
    {
        $stripe = $this->stripeFactory->make();

        $payload = [
            'duration' => $attributes['duration'],
        ];

        if ($attributes['duration'] === 'repeating') {
            $payload['duration_in_months'] = (int) $attributes['duration_in_months'];
        }

        if ($attributes['discount_type'] === 'percent') {
            $payload['percent_off'] = (float) $attributes['percent_off'];
        } else {
            $payload['amount_off'] = (int) $attributes['amount_off_cents'];
            $payload['currency'] = strtolower((string) config('cashier.currency', 'brl'));
        }

        if (filled($attributes['name'] ?? null)) {
            $payload['name'] = trim((string) $attributes['name']);
        }

        if (filled($attributes['offer_slug'] ?? null)) {
            $payload['metadata'] = [
                'offer_slug' => (string) $attributes['offer_slug'],
            ];
        }

        $coupon = $stripe->coupons->create($payload);

        return (string) $coupon->id;
    }
}
