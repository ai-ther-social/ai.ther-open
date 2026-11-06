<?php

declare(strict_types=1);

use App\Actions\User\CreateUser;
use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\PlanSeeder;

beforeEach(function () {
    config(['trypost.self_hosted' => false]);
    $this->seed(PlanSeeder::class);
});

test('user without subscription is redirected to subscribe', function () {
    $user = CreateUser::execute([
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'password' => 'password123',
        'registration_ip' => '127.0.0.1',
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);
    $user->forceFill(['email_verified_at' => now()])->save();

    $response = $this->actingAs($user->fresh())->get(route('app.workspace.channels'));

    $response->assertRedirect(route('marketing.pricing'));
});

test('a plan chosen before signing in is carried to checkout', function () {
    $user = CreateUser::execute([
        'name' => 'Alice',
        'email' => 'alice-plan@example.com',
        'password' => 'password123',
        'registration_ip' => '127.0.0.1',
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);
    $user->forceFill(['email_verified_at' => now()])->save();

    // What PreservesSelectedPlan writes when the visitor picks a plan on the
    // pricing page before being sent through Google/GitHub sign-in.
    session(['selected_plan_slug' => 'querubim']);

    // Checkout comes first: the plan picked on pricing goes straight to
    // Stripe through `subscribe`; Welcome only opens once the account pays.
    $this->actingAs($user->fresh())
        ->get(route('app.calendar'))
        ->assertRedirect(route('app.subscribe', ['plan' => 'querubim']));
});

test('user with active subscription can access the app', function () {
    $user = CreateUser::execute([
        'name' => 'Alice',
        'email' => 'alice2@example.com',
        'password' => 'password123',
        'registration_ip' => '127.0.0.1',
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $user->account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_test_'.fake()->uuid(),
        'stripe_status' => 'active',
        'stripe_price' => 'price_123',
    ]);

    $response = $this->actingAs($user->fresh())->get(route('app.workspace.channels'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('auth.subscriptionPaymentIssue', false)
        ->where('auth.paymentGraceEndsAt', null)
    );
});

test('user on trialing subscription (legacy trial-with-card) can access the app', function () {
    $account = Account::factory()->create([
        'trial_ends_at' => null,
        'stripe_id' => 'cus_test_'.fake()->uuid(),
    ]);
    $user = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $user->id]);

    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_test_'.fake()->uuid(),
        'stripe_status' => 'trialing',
        'stripe_price' => 'price_123',
        'trial_ends_at' => now()->addDays(5),
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $response = $this->actingAs($user->fresh())->get(route('app.workspace.channels'));

    $response->assertOk();
});

test('user with past_due subscription can access the app instead of being forced to subscribe', function () {
    $paymentGraceEndsAt = now()->addDays(3)->startOfSecond();
    $account = Account::factory()->create([
        'trial_ends_at' => null,
        'stripe_id' => 'cus_test_'.fake()->uuid(),
        'payment_grace_ends_at' => $paymentGraceEndsAt,
    ]);
    $user = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $user->id]);

    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_test_'.fake()->uuid(),
        'stripe_status' => 'past_due',
        'stripe_price' => 'price_123',
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $response = $this->actingAs($user->fresh())->get(route('app.workspace.channels'));

    $response->assertOk();
    $response->assertSessionMissing('errors');
    $response->assertInertia(fn ($page) => $page
        ->where('auth.subscriptionPaymentIssue', true)
        ->where('auth.paymentGraceEndsAt', $paymentGraceEndsAt->toIso8601ZuluString('microsecond'))
        ->where('auth.paymentGraceDays', 3)
        ->where('auth.canManageBilling', true)
    );
});

test('user with unpaid renewal keeps access during the three day payment grace period', function () {
    $account = Account::factory()->create([
        'trial_ends_at' => null,
        'payment_grace_ends_at' => now()->addDays(3),
    ]);
    $user = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $user->id]);

    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_test_'.fake()->uuid(),
        'stripe_status' => 'unpaid',
        'stripe_price' => 'price_123',
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $this->actingAs($user->fresh())
        ->get(route('app.calendar'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('auth.subscriptionPaymentIssue', true)
        );
});

test('owner is redirected to billing only after the payment grace period expires', function () {
    $account = Account::factory()->create([
        'trial_ends_at' => null,
        'payment_grace_ends_at' => now()->subSecond(),
    ]);
    $user = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $user->id]);

    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_test_'.fake()->uuid(),
        'stripe_status' => 'past_due',
        'stripe_price' => 'price_123',
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $this->actingAs($user->fresh())
        ->get(route('app.calendar'))
        ->assertRedirect(route('app.billing.index'));
});

test('a trial without a card can use the app until it ends', function () {
    $user = CreateUser::execute([
        'name' => 'Alice',
        'email' => 'alice-generic@example.com',
        'password' => 'password123',
        'registration_ip' => '127.0.0.1',
    ]);
    $user->account->update(['trial_ends_at' => now()->addDays(7)]);

    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user->fresh())->get(route('app.workspace.channels'))->assertOk();

    $this->travel(8)->days();

    // No plan was picked on pricing, so checkout starts there.
    $this->actingAs($user->fresh())->get(route('app.workspace.channels'))->assertRedirect(route('marketing.pricing'));
});
