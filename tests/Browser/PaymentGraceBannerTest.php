<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;

function paymentGraceBrowserUser(string $status, ?string $graceEndsAt): User
{
    $account = Account::factory()->create([
        'payment_grace_ends_at' => $graceEndsAt,
    ]);
    $user = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $user->id]);
    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_test_'.fake()->uuid(),
        'stripe_status' => $status,
        'stripe_price' => 'price_123',
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    return $user->fresh();
}

test('payment failure shows a responsive three day recovery banner without blocking the app', function () {
    config(['trypost.self_hosted' => false]);
    $this->actingAs(paymentGraceBrowserUser('past_due', now()->addDays(3)->toDateTimeString()));

    $page = visit(route('app.calendar'))->resize(390, 844);

    $page->assertPathIs('/app/calendar')
        ->assertVisible('@payment-grace-banner');

    $layout = $page->script(<<<'JS'
        (() => {
            const banner = document.querySelector('[data-testid="payment-grace-banner"]');
            const rect = banner?.getBoundingClientRect();

            return {
                width: Math.round(rect?.width ?? 0),
                left: Math.round(rect?.left ?? -1),
                right: Math.round(rect?.right ?? -1),
                viewport: window.innerWidth,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                hasRecoveryLink: Boolean(
                    banner?.querySelector('a[href="/app/settings/account/billing/portal"]'),
                ),
            };
        })()
    JS);

    expect($layout['width'])->toBeGreaterThan(0)
        ->and($layout['left'])->toBeGreaterThanOrEqual(0)
        ->and($layout['right'])->toBeLessThanOrEqual($layout['viewport'])
        ->and($layout['overflow'])->toBeLessThanOrEqual(2)
        ->and($layout['hasRecoveryLink'])->toBeTrue();
});

test('active paying subscriber never sees the payment recovery banner', function () {
    config(['trypost.self_hosted' => false]);
    $this->actingAs(paymentGraceBrowserUser('active', now()->subDay()->toDateTimeString()));

    visit(route('app.calendar'))
        ->resize(1280, 800)
        ->assertPathIs('/app/calendar')
        ->assertMissing('@payment-grace-banner');
});
