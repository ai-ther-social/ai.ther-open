<?php

declare(strict_types=1);

use App\Actions\Billing\StartSubscriptionCheckout;
use App\Enums\Plan\Slug;
use App\Models\Account;
use App\Models\Offer;
use App\Models\Plan;
use App\Models\User;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

beforeEach(function () {
    config(['cashier.secret' => 'sk_test_fake']);

    $this->socials = Plan::where('slug', Slug::Anjo)->firstOrFail();
    $this->socials->update(['stripe_monthly_price_id' => 'price_socials_monthly']);

    $this->account = Account::factory()->create();
    $this->account->update(['owner_id' => User::factory()->create(['account_id' => $this->account->id])->id]);

    $this->stripe = new class implements ClientInterface
    {
        /** @var array<string, mixed> */
        public array $session = [];

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
        {
            if (str_contains($absUrl, '/v1/checkout/sessions')) {
                $this->session = $params;

                return [json_encode(['id' => 'cs_fake', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.test/session']), 200, []];
            }

            if (str_contains($absUrl, '/v1/coupons/')) {
                return [json_encode(['id' => 'BF26_TEST', 'object' => 'coupon', 'percent_off' => 50, 'duration' => 'repeating', 'duration_in_months' => 3]), 200, []];
            }

            return [json_encode(['id' => 'cus_fake', 'object' => 'customer']), 200, []];
        }
    };

    ApiRequestor::setHttpClient($this->stripe);
});

test('a checkout without an offer uses the env trial recipe and hides the promotion code field by default', function () {
    app(StartSubscriptionCheckout::class)->redirect($this->account, 'price_socials_monthly', route('app.welcome.plan'), $this->socials);

    expect(data_get($this->stripe->session, 'allow_promotion_codes'))->toBeNull()
        ->and(data_get($this->stripe->session, 'discounts'))->toBeNull()
        ->and(data_get($this->stripe->session, 'subscription_data.trial_end'))->not->toBeNull();
});

test('a checkout without an offer takes a promotion code when the env recipe allows it', function () {
    config(['cashier.allow_promotion_codes' => true]);

    app(StartSubscriptionCheckout::class)->redirect($this->account, 'price_socials_monthly', route('app.welcome.plan'), $this->socials);

    expect(data_get($this->stripe->session, 'allow_promotion_codes'))->toBe('true')
        ->and(data_get($this->stripe->session, 'discounts'))->toBeNull()
        ->and(data_get($this->stripe->session, 'subscription_data.trial_end'))->not->toBeNull();
});

test('a reserved founder offer rides the checkout as a recurring coupon', function () {
    $this->socials->update([
        'founder_offer_enabled' => true,
        'founder_offer_price_cents' => 4900,
        'founder_offer_limit' => 50,
        'stripe_founder_coupon_id' => 'coupon_founder_test',
    ]);

    app(StartSubscriptionCheckout::class)->redirect($this->account, 'price_socials_monthly', route('app.welcome.plan'), $this->socials);

    expect(data_get($this->stripe->session, 'discounts.0.coupon'))->toBe('coupon_founder_test')
        ->and(data_get($this->stripe->session, 'allow_promotion_codes'))->toBeNull()
        ->and($this->account->fresh()->founderOfferClaim?->status)->toBe('reserved');
});

test('a coupon offer sends its coupon and no promotion code field, which Stripe rejects together', function () {
    $offer = Offer::factory()->create(['stripe_coupon_id' => 'BF26_TEST']);

    app(StartSubscriptionCheckout::class)->redirect($this->account, 'price_socials_monthly', route('app.welcome.plan'), $this->socials, $offer);

    expect(data_get($this->stripe->session, 'discounts.0.coupon'))->toBe('BF26_TEST')
        ->and(data_get($this->stripe->session, 'allow_promotion_codes'))->toBeNull();
});

test('a trial offer that does not allow promotion codes sends the trial without the field', function () {
    $offer = Offer::factory()->trial(8)->create();

    app(StartSubscriptionCheckout::class)->redirect($this->account, 'price_socials_monthly', route('app.welcome.plan'), $this->socials, $offer);

    expect(data_get($this->stripe->session, 'subscription_data.trial_end'))->not->toBeNull()
        ->and(data_get($this->stripe->session, 'allow_promotion_codes'))->toBeNull();
});
