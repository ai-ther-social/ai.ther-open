<?php

declare(strict_types=1);

use App\Enums\User\Goal;
use App\Enums\User\Persona;
use App\Enums\User\PreviousSoftware;
use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;

beforeEach(function () {
    config()->set('trypost.self_hosted', false);
});

test('redirects owners without app access to pricing when no plan was picked', function () {
    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id]);

    $this->actingAs($user)
        ->get(route('app.calendar'))
        ->assertRedirect(route('marketing.pricing'));
});

test('sends an owner with a picked plan straight to checkout', function () {
    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id]);

    $this->withSession(['selected_plan_slug' => 'querubim'])
        ->actingAs($user)
        ->get(route('app.calendar'))
        ->assertRedirect(route('app.subscribe', ['plan' => 'querubim']));
});

test('sends an owner to checkout carrying the preselected interval', function () {
    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id]);

    $this->withSession(['selected_billing_interval' => 'yearly'])
        ->actingAs($user)
        ->get(route('app.calendar'))
        ->assertRedirect(route('marketing.pricing', ['interval' => 'yearly']));
});

test('redirects members without app access straight to subscription required', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create(['account_id' => $owner->account_id]);
    $workspace = Workspace::factory()->create([
        'account_id' => $owner->account_id,
        'user_id' => $owner->id,
    ]);
    $workspace->members()->attach($member->id, membershipPivot('member'));
    $member->update(['current_workspace_id' => $workspace->id]);

    $this->actingAs($member->fresh())
        ->get(route('app.calendar'))
        ->assertRedirect(route('app.welcome.subscription-required'));
});

test('redirects to workspace create when subscribed but no workspace', function () {
    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id]);

    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_test_'.fake()->uuid(),
        'stripe_status' => 'active',
        'stripe_price' => 'price_123',
    ]);

    $this->actingAs($user)
        ->get(route('app.calendar'))
        ->assertRedirect(route('app.workspaces.create'));
});

test('passes through when subscribed and has workspace', function () {
    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id]);

    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_test_'.fake()->uuid(),
        'stripe_status' => 'active',
        'stripe_price' => 'price_123',
    ]);

    $this->actingAs($user)
        ->get(route('app.calendar'))
        ->assertOk();
});

test('offers historical subscribers a plan on entry while preserving read only history', function () {
    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $user->id]);
    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    $account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_canceled_'.fake()->uuid(),
        'stripe_status' => 'canceled',
        'stripe_price' => 'price_123',
        'ends_at' => now()->subMinute(),
    ]);

    $this->actingAs($user)
        ->get(route('app.calendar'))
        ->assertRedirect(route('marketing.pricing'));

    $this->actingAs($user)
        ->get(route('app.posts.index'))
        ->assertOk();

    $this->actingAs($user)
        ->post(route('app.onboarding.complete'))
        ->assertRedirect(route('marketing.pricing'));
});

test('skips subscription check when self-hosted is enabled', function () {
    config()->set('trypost.self_hosted', true);

    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id]);

    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $this->actingAs($user)
        ->get(route('app.calendar'))
        ->assertOk();
});

test('redirects to workspace create when self-hosted and no workspace', function () {
    config()->set('trypost.self_hosted', true);

    $account = Account::factory()->create();
    $user = User::factory()->create(['account_id' => $account->id]);

    $this->actingAs($user)
        ->get(route('app.calendar'))
        ->assertRedirect(route('app.workspaces.create'));
});

test('a former customer who already answered Welcome is offered pricing again, not Welcome', function () {
    $owner = User::factory()->create([
        'persona' => Persona::Agency,
        'goals' => [Goal::SaveTime->value],
        'previous_software' => PreviousSoftware::Buffer,
    ]);
    $owner->account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_former',
        'stripe_status' => 'canceled',
        'stripe_price' => 'price_123',
        'ends_at' => now()->subDay(),
    ]);

    $this->actingAs($owner->fresh())
        ->get(route('app.calendar'))
        ->assertRedirect(route('marketing.pricing'));

    $this->actingAs($owner->fresh())
        ->get(route('app.welcome.persona'))
        ->assertRedirect(route('marketing.pricing'));
});

test('a new owner without access is sent to checkout, never to Welcome', function () {
    $owner = User::factory()->create(['persona' => null]);

    $this->actingAs($owner)
        ->get(route('app.calendar'))
        ->assertRedirect(route('marketing.pricing'));

    $this->actingAs($owner)
        ->get(route('app.welcome.persona'))
        ->assertRedirect(route('marketing.pricing'));
});
