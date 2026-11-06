<?php

declare(strict_types=1);

use App\Models\Plan;
use App\Support\Billing\UpdateFounderOffer;
use Stripe\Coupon;
use Stripe\StripeClient;

/**
 * A percentage coupon has to survive Stripe's two-decimal limit while still
 * charging the advertised promotional price. Every launch plan is covered
 * because the ratio, and therefore the rounding, differs per plan.
 */
test('creates a two-decimal recurring coupon for every launch plan at its current monthly price', function (
    string $slug,
    int $priceCents,
    float $percentOff,
): void {
    $plan = Plan::query()->where('slug', $slug)->firstOrFail();

    $couponService = new class
    {
        /** @var array<string, mixed> */
        public array $parameters = [];

        public function create(array $parameters): Coupon
        {
            $this->parameters = $parameters;

            return Coupon::constructFrom(['id' => 'coupon_founder']);
        }
    };
    $stripe = new class($couponService) extends StripeClient
    {
        public function __construct(private readonly object $couponService) {}

        public function getService($name): object
        {
            return $this->couponService;
        }
    };
    app()->instance(StripeClient::class, $stripe);

    app(UpdateFounderOffer::class)->execute($plan, true, $priceCents, 100);

    $parameters = $couponService->parameters;

    expect($parameters)
        ->toMatchArray([
            'duration' => 'forever',
            'percent_off' => $percentOff,
            'name' => "ai.ther {$plan->name} Founder",
        ])
        // Stripe rejects a third decimal, so the value must already be rounded.
        ->and($parameters['percent_off'])->toBe(round($parameters['percent_off'], 2))
        // Stripe applies the percentage and rounds to cents: the customer must
        // land on the promotional price, never one cent above it.
        ->and((int) round($plan->monthly_price_cents * (1 - $parameters['percent_off'] / 100)))
        ->toBe($priceCents);

    expect($plan->fresh()->stripe_founder_coupon_id)->toBe('coupon_founder');
})->with([
    // R$ 39.00 -> R$ 29.00: 25.6410...% must become 25.64%.
    'anjo' => ['anjo', 2900, 25.64],
    // R$ 89.00 -> R$ 67.00: 24.7191...% must become 24.72%.
    'querubim' => ['querubim', 6700, 24.72],
    // R$ 179.00 -> R$ 149.00: 16.7597...% must become 16.76%. Serafim has no
    // public Founder offer today; the row proves the rounding is not specific
    // to the two configured plans.
    'serafim' => ['serafim', 14900, 16.76],
]);

test('the founder percentage is always rounded to at most two decimals', function (int $priceCents, float $percentOff): void {
    $plan = Plan::query()->where('slug', 'anjo')->firstOrFail();

    $couponService = new class
    {
        /** @var array<string, mixed> */
        public array $parameters = [];

        public function create(array $parameters): Coupon
        {
            $this->parameters = $parameters;

            return Coupon::constructFrom(['id' => 'coupon_founder']);
        }
    };
    $stripe = new class($couponService) extends StripeClient
    {
        public function __construct(private readonly object $couponService) {}

        public function getService($name): object
        {
            return $this->couponService;
        }
    };
    app()->instance(StripeClient::class, $stripe);

    app(UpdateFounderOffer::class)->execute($plan, true, $priceCents, 100);

    expect($couponService->parameters['percent_off'])->toBe($percentOff);
})->with([
    [2900, 25.64],
    [2700, 30.77],
    [100, 97.44],
]);
