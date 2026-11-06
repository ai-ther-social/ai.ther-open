<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;

test('billing page shows the annual savings prompt and confirms before switching', function () {
    config(['trypost.self_hosted' => false]);

    $plan = Plan::query()->where('slug', 'anjo')->firstOrFail();
    $plan->update([
        'stripe_monthly_price_id' => 'price_monthly',
        'stripe_yearly_price_id' => 'price_yearly',
    ]);

    $account = Account::factory()->create(['plan_id' => $plan->id]);
    $user = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $user->id]);
    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_'.fake()->uuid(),
        'stripe_status' => 'active',
        'stripe_price' => 'price_monthly',
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $this->actingAs($user->fresh());

    // The exact BRL copy is asserted server-side in the billing index feature
    // tests; here we drive the prompt, the headline and the confirmation step.
    visit(route('app.billing.index'))
        ->assertPathIs('/app/settings/account/billing')
        ->assertVisible('@annual-upsell')
        ->assertSee('Get 2 months free')
        ->assertScript(
            <<<'JS'
                (() => {
                    const text = document.querySelector('[data-testid="annual-upsell-saving"]')?.textContent ?? '';

                    // ICU renders "R$78" or "R$ 78" depending on the platform,
                    // so compare ignoring every kind of whitespace.
                    return text.replace(/\s+/g, '') === 'YousaveR$78peryearbyswitchingtoannual';
                })()
            JS,
            true,
        )
        ->click('@annual-upsell-cta')
        ->assertVisible('@confirm-annual-switch');
});
