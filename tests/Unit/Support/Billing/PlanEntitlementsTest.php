<?php

declare(strict_types=1);

use App\Enums\Plan\Slug;
use App\Enums\UserWorkspace\Role;
use App\Models\Account;
use App\Models\Invite;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Billing\PlanEntitlements;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    config()->set('trypost.self_hosted', false);

    $this->plan = Plan::query()->where('slug', Slug::Anjo)->firstOrFail();
    $this->plan->update([
        'workspace_limit' => 1,
        'editor_limit' => 1,
    ]);
    $this->account = Account::factory()->create(['plan_id' => $this->plan->id]);
    $this->owner = User::factory()->create(['account_id' => $this->account->id]);
    $this->account->update(['owner_id' => $this->owner->id]);
    $this->workspace = Workspace::factory()->create([
        'account_id' => $this->account->id,
        'user_id' => $this->owner->id,
    ]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
});

test('blocks workspaces at the account plan limit', function () {
    expect(PlanEntitlements::canCreateWorkspace($this->account))->toBeFalse()
        ->and(fn () => PlanEntitlements::assertCanCreateWorkspace($this->account))
        ->toThrow(ValidationException::class);
});

test('does not count the account owner as an editor seat', function () {
    expect(PlanEntitlements::editorSeatsUsed($this->workspace))->toBe(0);

    PlanEntitlements::assertCanAddRole($this->workspace, Role::Member);
});

test('counts members and pending invitations against editor seats', function () {
    $member = User::factory()->create(['account_id' => $this->account->id]);
    $this->workspace->members()->attach($member->id, membershipPivot('member'));

    expect(PlanEntitlements::editorSeatsUsed($this->workspace))->toBe(1)
        ->and(PlanEntitlements::canAddRole($this->workspace, Role::Member))->toBeFalse()
        ->and(PlanEntitlements::canAddRole($this->workspace, Role::Viewer))->toBeTrue()
        ->and(fn () => PlanEntitlements::assertCanAddRole($this->workspace, Role::Admin))
        ->toThrow(ValidationException::class);

    $this->workspace->members()->detach($member->id);
    Invite::factory()->create([
        'account_id' => $this->account->id,
        'invited_by' => $this->owner->id,
        'is_admin' => false,
        'requires_approval' => false,
        'workspaces' => [$this->workspace->id],
    ]);

    expect(PlanEntitlements::editorSeatsUsed($this->workspace))->toBe(1)
        ->and(fn () => PlanEntitlements::assertCanAddRole($this->workspace, Role::Member))
        ->toThrow(ValidationException::class);
});

test('viewers do not consume editor seats', function () {
    $viewer = User::factory()->create(['account_id' => $this->account->id]);
    $this->workspace->members()->attach($viewer->id, membershipPivot('viewer'));

    expect(PlanEntitlements::editorSeatsUsed($this->workspace))->toBe(0);

    PlanEntitlements::assertCanAddRole($this->workspace, Role::Viewer);
});

test('self hosted installations bypass workspace and editor limits', function () {
    config()->set('trypost.self_hosted', true);
    $member = User::factory()->create(['account_id' => $this->account->id]);
    $this->workspace->members()->attach($member->id, membershipPivot('member'));

    expect(PlanEntitlements::canCreateWorkspace($this->account))->toBeTrue();

    PlanEntitlements::assertCanAddRole($this->workspace, Role::Admin);
});

test('a pending downgrade applies its workspace limit before the effective date', function () {
    $currentPlan = Plan::query()->where('slug', Slug::Serafim)->firstOrFail();
    $this->account->update([
        'plan_id' => $currentPlan->id,
        'pending_plan_id' => $this->plan->id,
        'pending_plan_effective_at' => now()->addMonth(),
        'stripe_plan_schedule_id' => 'sub_sched_anjo',
    ]);

    expect(PlanEntitlements::canCreateWorkspace($this->account->fresh()))->toBeFalse();
});

test('a pending downgrade applies its editor limit before the effective date', function () {
    $currentPlan = Plan::query()->where('slug', Slug::Serafim)->firstOrFail();
    $this->account->update([
        'plan_id' => $currentPlan->id,
        'pending_plan_id' => $this->plan->id,
        'pending_plan_effective_at' => now()->addMonth(),
        'stripe_plan_schedule_id' => 'sub_sched_anjo',
    ]);

    User::factory()->count(1)->create(['account_id' => $this->account->id])
        ->each(fn (User $user) => $this->workspace->members()->attach($user->id, membershipPivot('member')));

    expect(fn () => PlanEntitlements::assertCanAddRole($this->workspace, Role::Admin))
        ->toThrow(ValidationException::class);
});
