<?php

declare(strict_types=1);

use App\Enums\Plan\Slug;
use App\Models\Account;
use App\Models\Plan;
use App\Models\User;
use Stripe\Subscription as StripeSubscription;

beforeEach(function (): void {
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.billing.require_card_for_trial', true);

    $this->anjo = Plan::query()->where('slug', Slug::Anjo)->firstOrFail();
    $this->querubim = Plan::query()->where('slug', Slug::Querubim)->firstOrFail();
    $this->serafim = Plan::query()->where('slug', Slug::Serafim)->firstOrFail();
    $this->account = Account::factory()->create(['plan_id' => $this->anjo->id]);
    $this->user = User::factory()->create(['account_id' => $this->account->id]);
    $this->account->update(['owner_id' => $this->user->id]);
});

test('guests cannot continue an authenticated account', function (): void {
    $this->post(route('account.continue'), ['plan' => 'querubim'])
        ->assertRedirect(route('login'));
});

test('first time subscriber continues to the checkout for the selected plan', function (): void {
    $this->actingAs($this->user)
        ->post(route('account.continue'), ['plan' => 'querubim'])
        ->assertRedirect(route('app.subscribe', ['plan' => 'querubim']));

    expect($this->account->fresh()->plan->slug)->toBe(Slug::Querubim);
});

test('first time subscriber continues to the annual checkout when yearly was selected earlier', function (): void {
    $this->withSession(['selected_billing_interval' => 'yearly'])
        ->actingAs($this->user)
        ->post(route('account.continue'), ['plan' => 'querubim'])
        ->assertRedirect(route('app.subscribe', ['plan' => 'querubim', 'interval' => 'yearly']));

    expect($this->account->fresh()->plan->slug)->toBe(Slug::Querubim);
});

test('account continuation accepts the interval from the request', function (): void {
    $this->actingAs($this->user)
        ->post(route('account.continue'), ['plan' => 'querubim', 'interval' => 'yearly'])
        ->assertRedirect(route('app.subscribe', ['plan' => 'querubim', 'interval' => 'yearly']));

    expect($this->account->fresh()->plan->slug)->toBe(Slug::Querubim);
});

test('annual account continuation shows payment options when prepaid checkout is enabled', function (): void {
    config()->set('trypost.billing.annual_manual_checkout', true);

    $this->actingAs($this->user)
        ->post(route('account.continue'), ['plan' => 'querubim', 'interval' => 'yearly'])
        ->assertRedirect(route('home', ['interval' => 'yearly']));

    expect($this->account->fresh()->plan->slug)->toBe(Slug::Querubim);
});

test('unverified owner keeps the selected plan and continues to verification', function (): void {
    $user = User::factory()->unverified()->create(['account_id' => $this->account->id]);
    $this->account->update(['owner_id' => $user->id]);

    $this->actingAs($user->fresh())
        ->post(route('account.continue'), ['plan' => 'serafim'])
        ->assertRedirect(route('verification.notice'));

    expect($this->account->fresh()->plan->slug)->toBe(Slug::Serafim);
});

test('subscribed owners continue directly to the app', function (): void {
    subscribeAccount($this->account);

    $this->actingAs($this->user)
        ->post(route('account.continue'), ['plan' => 'serafim'])
        ->assertRedirect(route('app.home'));

    expect($this->account->fresh()->plan->slug)->toBe(Slug::Anjo);
});

test('returning subscribers can checkout a different plan without changing the stored plan early', function (): void {
    $this->account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_cancelled',
        'stripe_status' => StripeSubscription::STATUS_CANCELED,
        'stripe_price' => 'price_anjo',
        'ends_at' => now()->subDay(),
    ]);

    $this->actingAs($this->user)
        ->post(route('account.continue'), ['plan' => 'serafim'])
        ->assertRedirect(route('app.subscribe', ['plan' => 'serafim']));

    expect($this->account->fresh()->plan->slug)->toBe(Slug::Anjo);
});
