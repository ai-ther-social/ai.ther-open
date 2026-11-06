<?php

declare(strict_types=1);

use App\Enums\Plan\Slug;
use App\Models\Account;
use App\Models\Offer;
use App\Models\Plan;
use App\Models\Workspace;
use App\Support\Billing\ConfigureSubscriptionCheckout;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\SubscriptionBuilder;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->account = Account::factory()->create();
});

function givePriorSubscription(Account $account, string $status = 'canceled'): void
{
    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_'.fake()->uuid(),
        'stripe_status' => $status,
        'stripe_price' => 'price_monthly_test',
    ]);
    $account->unsetRelation('subscriptions');
}

function trialExpiresAt(SubscriptionBuilder $subscription): ?Carbon
{
    $property = (new ReflectionClass($subscription))->getProperty('trialExpires');

    return $property->getValue($subscription);
}

function socialsPlan(): Plan
{
    return Plan::where('slug', Slug::Anjo)->firstOrFail();
}

function claimOfferFor(Account $account, Offer $offer): Offer
{
    $account->offers()->attach($offer, ['claimed_at' => now()]);

    return $offer;
}

function configureCheckout(Account $account): SubscriptionBuilder
{
    $subscription = $account->newSubscription(Account::SUBSCRIPTION_NAME, 'price_monthly_test');

    ConfigureSubscriptionCheckout::apply($subscription, $account, $account->currentOffer());

    return $subscription;
}

test('without an offer the env recipe gives a first-time subscriber the advertised trial and hides the promotion code field by default', function () {
    Carbon::setTestNow('2026-08-07 12:00:00');

    $subscription = configureCheckout($this->account);

    expect($subscription->couponId)->toBeNull()
        ->and(trialExpiresAt($subscription)?->toDateTimeString())->toBe('2026-08-15 12:00:00')
        ->and($subscription->allowPromotionCodes)->toBeFalse();
});

test('an offer that does not allow promotion codes hides the field', function () {
    claimOfferFor($this->account, Offer::factory()->trial(8)->create());

    expect(configureCheckout($this->account)->allowPromotionCodes)->toBeFalse();
});

test('an offer that allows promotion codes shows the field', function () {
    claimOfferFor($this->account, Offer::factory()->trial(8)->allowingPromotionCodes()->create());

    expect(configureCheckout($this->account)->allowPromotionCodes)->toBeTrue();
});

test('a trial offer gives a first-time subscriber its trial', function () {
    Carbon::setTestNow('2026-08-07 12:00:00');
    claimOfferFor($this->account, Offer::factory()->trial(8)->firstSubscriptionOnly()->create());

    $subscription = configureCheckout($this->account);

    expect($subscription->couponId)->toBeNull()
        ->and(trialExpiresAt($subscription)?->toDateTimeString())->toBe('2026-08-15 12:00:00');
});

test('an offer trial replaces the env trial instead of being dropped', function () {
    Carbon::setTestNow('2026-08-07 12:00:00');
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.trial_days' => 7,
        'cashier.first_month_coupon_id' => '',
    ]);
    claimOfferFor($this->account, Offer::factory()->trial(3)->create());

    $subscription = configureCheckout($this->account);

    // The env recipe would give 8 days (7 + the Checkout buffer); the offer's
    // own 3 days win, which is what every checkout entry point must keep.
    expect(trialExpiresAt($subscription)?->toDateTimeString())->toBe('2026-08-10 12:00:00');
});

test('a trial offer does not stack on the trial the account already holds', function () {
    Carbon::setTestNow('2026-08-07 12:00:00');
    claimOfferFor($this->account, Offer::factory()->trial(14)->create());
    $this->account->update(['trial_ends_at' => now()->addDays(5)]);

    // Account::currentOffer() drops trial offers while a trial is running;
    // this pins the behaviour at the model boundary too.
    expect($this->account->fresh()->isOnTrial())->toBeTrue()
        ->and($this->account->currentOffer())->toBeNull();
});

test('an offer trial does not stack on a generic trial the account already holds', function () {
    Carbon::setTestNow('2026-08-07 12:00:00');
    $this->account->update(['trial_ends_at' => now()->addDays(5)]);
    $offer = claimOfferFor($this->account, Offer::factory()->trial(14)->create());

    $subscription = $this->account->newSubscription(Account::SUBSCRIPTION_NAME, 'price_monthly_test');

    ConfigureSubscriptionCheckout::apply($subscription, $this->account->fresh(), $offer);

    expect(trialExpiresAt($subscription))->toBeNull();
});

test('a former customer gets no first-subscription trial', function () {
    claimOfferFor($this->account, Offer::factory()->trial(8)->firstSubscriptionOnly()->create());
    givePriorSubscription($this->account);

    expect(trialExpiresAt(configureCheckout($this->account)))->toBeNull();
});

test('a checkout that never became billable still counts as first-time', function (string $status) {
    claimOfferFor($this->account, Offer::factory()->trial(8)->firstSubscriptionOnly()->create());
    givePriorSubscription($this->account, $status);

    expect(trialExpiresAt(configureCheckout($this->account)))->not->toBeNull();
})->with(['incomplete', 'incomplete_expired']);

test('a trial offer keeps the promotion code field, which Stripe accepts with a trial', function () {
    claimOfferFor($this->account, Offer::factory()->trial(8)->allowingPromotionCodes()->create());

    $subscription = configureCheckout($this->account);

    expect($subscription->allowPromotionCodes)->toBeTrue()
        ->and(trialExpiresAt($subscription))->not->toBeNull();
});

test('a coupon fails loudly when the offer also enables the promotion code field', function () {
    claimOfferFor($this->account, Offer::factory()->allowingPromotionCodes()->create(['stripe_coupon_id' => 'BF26_50']));

    expect(fn () => configureCheckout($this->account))
        ->toThrow(RuntimeException::class, 'Cannot apply a fixed Checkout coupon while the promotion code field is enabled');
});

test('an offer can carry a coupon and a trial together', function () {
    claimOfferFor($this->account, Offer::factory()->create(['stripe_coupon_id' => 'BF26_50', 'trial_days' => 8]));

    $subscription = configureCheckout($this->account);

    expect($subscription->couponId)->toBe('BF26_50')
        ->and(trialExpiresAt($subscription))->not->toBeNull();
});

test('clamps a one-day trial to the Stripe Checkout minimum of two days', function () {
    Carbon::setTestNow('2026-08-07 12:00:00');
    claimOfferFor($this->account, Offer::factory()->trial(1)->create());

    expect(trialExpiresAt(configureCheckout($this->account))?->toDateTimeString())->toBe('2026-08-09 12:00:00');
});

test('an offer applies to a former customer', function () {
    givePriorSubscription($this->account);
    claimOfferFor($this->account, Offer::factory()->create(['stripe_coupon_id' => 'BF26_50']));

    expect(configureCheckout($this->account)->couponId)->toBe('BF26_50');
});

test('a first-subscription offer skips an account that was billed before', function () {
    claimOfferFor($this->account, Offer::factory()->firstSubscriptionOnly()->create(['stripe_coupon_id' => 'FIRST_MONTH_1']));

    expect(configureCheckout($this->account)->couponId)->toBe('FIRST_MONTH_1');

    givePriorSubscription($this->account);

    expect($this->account->currentOffer())->toBeNull();
});

test('does not apply an expired offer', function () {
    claimOfferFor($this->account, Offer::factory()->expired()->create(['stripe_coupon_id' => 'BF26_50']));

    expect(configureCheckout($this->account)->couponId)->toBeNull();
});

test('an offer with zero trial days gives no trial', function () {
    claimOfferFor($this->account, Offer::factory()->trial(0)->create());

    expect(trialExpiresAt(configureCheckout($this->account)))->toBeNull();
});

// ========================================
// The env recipe, used when no offer applies
// ========================================

test('recipe A reserves checkout completion time after the advertised seven-day trial', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.trial_days' => 7,
        'cashier.first_month_coupon_id' => '',
        'cashier.allow_promotion_codes' => false,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);

    Carbon::setTestNow('2026-08-07 12:00:00');

    $subscription = configureCheckout($this->account);

    expect($subscription->couponId)->toBeNull()
        ->and($subscription->allowPromotionCodes)->toBeFalse()
        ->and(trialExpiresAt($subscription)?->toDateTimeString())->toBe('2026-08-15 12:00:00');
});

test('recipe B applies the first-month coupon and skips trial days', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.first_month_coupon_id' => 'TRIAL1USD',
        'cashier.allow_promotion_codes' => false,
        'cashier.trial_days' => 7,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);

    $subscription = configureCheckout($this->account);

    expect($subscription->couponId)->toBe('TRIAL1USD')
        ->and($subscription->allowPromotionCodes)->toBeFalse()
        ->and(trialExpiresAt($subscription))->toBeNull();
});

test('recipe C applies trial days and allows promotion codes', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.trial_days' => 7,
        'cashier.first_month_coupon_id' => '',
        'cashier.allow_promotion_codes' => true,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);

    Carbon::setTestNow('2026-08-07 12:00:00');

    $subscription = configureCheckout($this->account);

    expect($subscription->couponId)->toBeNull()
        ->and($subscription->allowPromotionCodes)->toBeTrue()
        ->and(trialExpiresAt($subscription)?->toDateTimeString())->toBe('2026-08-15 12:00:00');
});

test('recipe D charges immediately with promotion codes and no trial', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.trial_days' => 0,
        'cashier.first_month_coupon_id' => '',
        'cashier.allow_promotion_codes' => true,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);

    $subscription = configureCheckout($this->account);

    expect(trialExpiresAt($subscription))->toBeNull()
        ->and($subscription->couponId)->toBeNull()
        ->and($subscription->allowPromotionCodes)->toBeTrue();
});

test('the founder coupon stays recurring while preserving the first checkout trial', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.trial_days' => 7,
        'cashier.first_month_coupon_id' => '',
        'cashier.allow_promotion_codes' => false,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);

    Carbon::setTestNow('2026-08-07 12:00:00');

    $subscription = $this->account->newSubscription(Account::SUBSCRIPTION_NAME, 'price_monthly_test');

    ConfigureSubscriptionCheckout::apply($subscription, $this->account, null, 'coupon_anjo_founder');

    expect($subscription->couponId)->toBe('coupon_anjo_founder')
        ->and($subscription->allowPromotionCodes)->toBeFalse()
        ->and(trialExpiresAt($subscription)?->toDateTimeString())->toBe('2026-08-15 12:00:00');
});

test('the founder coupon fails loudly when promotion codes are enabled', function () {
    config(['cashier.allow_promotion_codes' => true]);
    Workspace::factory()->create(['account_id' => $this->account->id]);

    $subscription = $this->account->newSubscription(Account::SUBSCRIPTION_NAME, 'price_monthly_test');

    expect(fn () => ConfigureSubscriptionCheckout::apply($subscription, $this->account, null, 'coupon_anjo_founder'))
        ->toThrow(RuntimeException::class, 'Cannot apply a fixed Checkout coupon while the promotion code field is enabled');
});

test('a qualifying first-month coupon fails loudly when promotion codes are enabled', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.first_month_coupon_id' => 'TRIAL1USD',
        'cashier.allow_promotion_codes' => true,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);

    $subscription = $this->account->newSubscription(Account::SUBSCRIPTION_NAME, 'price_monthly_test');

    expect(fn () => ConfigureSubscriptionCheckout::apply($subscription, $this->account))
        ->toThrow(RuntimeException::class, 'Cannot apply a fixed Checkout coupon while the promotion code field is enabled');

    expect($subscription->couponId)->toBeNull()
        ->and(trialExpiresAt($subscription))->toBeNull();
});

test('does not throw when coupon and promotion codes are both set but multiple workspaces skip the coupon', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.first_month_coupon_id' => 'TRIAL1USD',
        'cashier.allow_promotion_codes' => true,
        'cashier.trial_days' => 7,
    ]);
    Workspace::factory()->count(2)->create(['account_id' => $this->account->id]);

    Carbon::setTestNow('2026-08-07 12:00:00');

    $subscription = configureCheckout($this->account);

    expect($subscription->couponId)->toBeNull()
        ->and($subscription->allowPromotionCodes)->toBeTrue()
        ->and(trialExpiresAt($subscription)?->toDateTimeString())->toBe('2026-08-15 12:00:00');
});

test('does not throw when coupon and promotion codes are both set but a prior subscription skips the coupon', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.first_month_coupon_id' => 'TRIAL1USD',
        'cashier.allow_promotion_codes' => true,
        'cashier.trial_days' => 7,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);
    givePriorSubscription($this->account);

    $subscription = configureCheckout($this->account);

    expect($subscription->couponId)->toBeNull()
        ->and($subscription->allowPromotionCodes)->toBeTrue()
        ->and(trialExpiresAt($subscription))->toBeNull();
});

test('still applies the first-month coupon when the only prior subscription is incomplete_expired', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.first_month_coupon_id' => 'TRIAL1USD',
        'cashier.allow_promotion_codes' => false,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);
    givePriorSubscription($this->account, 'incomplete_expired');

    expect(configureCheckout($this->account)->couponId)->toBe('TRIAL1USD');
});

test('still applies the first-month coupon when the only prior subscription is incomplete', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.first_month_coupon_id' => 'TRIAL1USD',
        'cashier.allow_promotion_codes' => false,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);
    givePriorSubscription($this->account, 'incomplete');

    expect(configureCheckout($this->account)->couponId)->toBe('TRIAL1USD');
});

test('clamps a one-day env trial to the Stripe Checkout minimum of two days', function () {
    config([
        'trypost.billing.require_card_for_trial' => true,
        'cashier.trial_days' => 1,
        'cashier.first_month_coupon_id' => '',
        'cashier.allow_promotion_codes' => false,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);

    Carbon::setTestNow('2026-08-07 12:00:00');

    expect(trialExpiresAt(configureCheckout($this->account))?->toDateTimeString())->toBe('2026-08-09 12:00:00');
});

test('no-card mode skips the coupon and keeps the promotion code field', function () {
    config([
        'trypost.billing.require_card_for_trial' => false,
        'cashier.first_month_coupon_id' => 'TRIAL1USD',
        'cashier.allow_promotion_codes' => true,
        'cashier.trial_days' => 7,
    ]);
    Workspace::factory()->create(['account_id' => $this->account->id]);

    $subscription = configureCheckout($this->account);

    expect($subscription->couponId)->toBeNull()
        ->and($subscription->allowPromotionCodes)->toBeTrue()
        ->and(trialExpiresAt($subscription))->toBeNull();
});
