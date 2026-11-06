<?php

declare(strict_types=1);

use App\Actions\Billing\ChangeAccountPlan;
use App\Contracts\Billing\SubscriptionPlanGateway;
use App\Enums\Billing\Interval;
use App\Enums\Plan\Slug;
use App\Models\Account;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Billing\ScheduledPlanChange;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    config()->set('trypost.self_hosted', false);

    $this->plans = collect([
        Slug::Anjo->value => 'price_anjo_monthly',
        Slug::Querubim->value => 'price_querubim_monthly',
        Slug::Serafim->value => 'price_serafim_monthly',
    ])->mapWithKeys(function (string $priceId, string $slug): array {
        $plan = Plan::query()->where('slug', $slug)->firstOrFail();
        $plan->update(['stripe_monthly_price_id' => $priceId]);

        return [$slug => $plan->fresh()];
    });

    $this->account = Account::factory()->create([
        'plan_id' => $this->plans[Slug::Anjo->value]->id,
    ]);
    $this->owner = User::factory()->create(['account_id' => $this->account->id]);
    $this->account->update(['owner_id' => $this->owner->id]);
    $this->workspace = Workspace::factory()->create([
        'account_id' => $this->account->id,
        'user_id' => $this->owner->id,
    ]);
    $this->workspace->members()->attach($this->owner->id, membershipPivot('admin'));
    $this->owner->update(['current_workspace_id' => $this->workspace->id]);
    $this->subscription = $this->account->subscriptions()->create([
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_plan_change',
        'stripe_status' => 'active',
        'stripe_price' => 'price_anjo_monthly',
        'quantity' => 1,
    ]);

    $this->gateway = Mockery::mock(SubscriptionPlanGateway::class);
    app()->instance(SubscriptionPlanGateway::class, $this->gateway);
});

test('an owner can upgrade an existing subscription immediately', function () {
    $targetPlan = $this->plans[Slug::Querubim->value];

    $this->gateway
        ->shouldReceive('swapNow')
        ->once()
        ->withArgs(fn (Subscription $subscription, Plan $plan, Interval $interval): bool => $subscription->is($this->subscription)
            && $plan->is($targetPlan)
            && $interval === Interval::Monthly);
    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');
    $this->gateway->shouldNotReceive('cancelScheduledChange');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('flash.success', __('billing.flash.plan_changed', ['plan' => 'Querubim']));

    expect($this->account->fresh()->plan_id)->toBe($targetPlan->id)
        ->and($this->account->fresh()->pending_plan_id)->toBeNull();
});

test('an annual subscriber upgrading keeps yearly billing', function () {
    $currentPlan = $this->plans[Slug::Anjo->value];
    $targetPlan = $this->plans[Slug::Querubim->value];
    $currentPlan->update(['stripe_yearly_price_id' => 'price_anjo_yearly']);
    $targetPlan->update(['stripe_yearly_price_id' => 'price_querubim_yearly']);
    $this->subscription->update(['stripe_price' => 'price_anjo_yearly']);

    $this->gateway
        ->shouldReceive('swapNow')
        ->once()
        ->withArgs(fn (Subscription $subscription, Plan $plan, Interval $interval): bool => $subscription->is($this->subscription)
            && $plan->is($targetPlan)
            && $interval === Interval::Yearly);
    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');
    $this->gateway->shouldNotReceive('cancelScheduledChange');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('flash.success', __('billing.flash.plan_changed', ['plan' => 'Querubim']));

    expect($this->account->fresh()->plan_id)->toBe($targetPlan->id);
});

test('a compatible downgrade remains on the current plan until the cycle ends', function () {
    $currentPlan = $this->plans[Slug::Serafim->value];
    $targetPlan = $this->plans[Slug::Querubim->value];
    $effectiveAt = CarbonImmutable::parse('2026-10-09 12:00:00');
    $this->account->update(['plan_id' => $currentPlan->id]);
    $this->subscription->update(['stripe_price' => 'price_serafim_monthly']);

    $this->gateway->shouldNotReceive('swapNow');
    $this->gateway
        ->shouldReceive('scheduleAtPeriodEnd')
        ->once()
        ->withArgs(fn (Subscription $subscription, Plan $current, Plan $target, Interval $interval): bool => $subscription->is($this->subscription)
            && $current->is($currentPlan)
            && $target->is($targetPlan)
            && $interval === Interval::Monthly)
        ->andReturn(new ScheduledPlanChange('sub_sched_querubim', $effectiveAt));
    $this->gateway->shouldNotReceive('cancelScheduledChange');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('flash.success', __('billing.flash.plan_change_scheduled', ['plan' => 'Querubim']));

    $account = $this->account->fresh();

    expect($account->plan_id)->toBe($currentPlan->id)
        ->and($account->pending_plan_id)->toBe($targetPlan->id)
        ->and($account->stripe_plan_schedule_id)->toBe('sub_sched_querubim')
        ->and($account->pending_plan_effective_at?->equalTo($effectiveAt))->toBeTrue();
});

test('an annual subscriber downgrading schedules the yearly target phase', function () {
    $currentPlan = $this->plans[Slug::Serafim->value];
    $targetPlan = $this->plans[Slug::Querubim->value];
    $effectiveAt = CarbonImmutable::parse('2026-10-09 12:00:00');
    $currentPlan->update(['stripe_yearly_price_id' => 'price_serafim_yearly']);
    $targetPlan->update(['stripe_yearly_price_id' => 'price_querubim_yearly']);
    $this->account->update(['plan_id' => $currentPlan->id]);
    $this->subscription->update(['stripe_price' => 'price_serafim_yearly']);

    $this->gateway->shouldNotReceive('swapNow');
    $this->gateway
        ->shouldReceive('scheduleAtPeriodEnd')
        ->once()
        ->withArgs(fn (Subscription $subscription, Plan $current, Plan $target, Interval $interval): bool => $subscription->is($this->subscription)
            && $current->is($currentPlan)
            && $target->is($targetPlan)
            && $interval === Interval::Yearly)
        ->andReturn(new ScheduledPlanChange('sub_sched_querubim', $effectiveAt));
    $this->gateway->shouldNotReceive('cancelScheduledChange');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('flash.success', __('billing.flash.plan_change_scheduled', ['plan' => 'Querubim']));

    $account = $this->account->fresh();

    expect($account->plan_id)->toBe($currentPlan->id)
        ->and($account->pending_plan_id)->toBe($targetPlan->id)
        ->and($account->stripe_plan_schedule_id)->toBe('sub_sched_querubim')
        ->and($account->pending_plan_effective_at?->equalTo($effectiveAt))->toBeTrue();
});

test('a failed local downgrade save cancels the Stripe schedule', function () {
    $currentPlan = $this->plans[Slug::Serafim->value];
    $targetPlan = $this->plans[Slug::Querubim->value];
    $effectiveAt = CarbonImmutable::parse('2026-10-09 12:00:00');
    $this->account->update(['plan_id' => $currentPlan->id]);
    $this->subscription->update(['stripe_price' => 'price_serafim_monthly']);

    $this->gateway
        ->shouldReceive('scheduleAtPeriodEnd')
        ->once()
        ->andReturnUsing(function () use ($targetPlan, $effectiveAt): ScheduledPlanChange {
            $targetPlan->deleteOrFail();

            return new ScheduledPlanChange('sub_sched_querubim', $effectiveAt);
        });
    $this->gateway
        ->shouldReceive('cancelScheduledChange')
        ->once()
        ->withArgs(fn (Subscription $subscription, string $scheduleId): bool => $subscription->is($this->subscription)
            && $scheduleId === 'sub_sched_querubim');

    expect(fn () => app(ChangeAccountPlan::class)->execute($this->account, $targetPlan))
        ->toThrow(QueryException::class);
});

test('repeating the same pending downgrade does not create another Stripe schedule', function () {
    $currentPlan = $this->plans[Slug::Serafim->value];
    $targetPlan = $this->plans[Slug::Querubim->value];
    $this->account->update([
        'plan_id' => $currentPlan->id,
        'pending_plan_id' => $targetPlan->id,
        'pending_plan_effective_at' => now()->addMonth(),
        'stripe_plan_schedule_id' => 'sub_sched_querubim',
    ]);
    $this->subscription->update(['stripe_price' => 'price_serafim_monthly']);

    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');
    $this->gateway->shouldNotReceive('cancelScheduledChange');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHasNoErrors();

    expect($this->account->fresh()->stripe_plan_schedule_id)->toBe('sub_sched_querubim');
});

test('selecting another downgrade replaces the prior schedule', function () {
    $currentPlan = $this->plans[Slug::Serafim->value];
    $targetPlan = $this->plans[Slug::Querubim->value];
    $effectiveAt = CarbonImmutable::parse('2026-10-09 12:00:00');
    $this->account->update([
        'plan_id' => $currentPlan->id,
        'pending_plan_id' => $this->plans[Slug::Anjo->value]->id,
        'pending_plan_effective_at' => now()->addMonth(),
        'stripe_plan_schedule_id' => 'sub_sched_anjo',
    ]);
    $this->subscription->update(['stripe_price' => 'price_serafim_monthly']);

    $this->gateway
        ->shouldReceive('cancelScheduledChange')
        ->once()
        ->withArgs(fn (Subscription $subscription, string $scheduleId): bool => $subscription->is($this->subscription)
            && $scheduleId === 'sub_sched_anjo');
    $this->gateway
        ->shouldReceive('scheduleAtPeriodEnd')
        ->once()
        ->andReturn(new ScheduledPlanChange('sub_sched_querubim', $effectiveAt));

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHasNoErrors();

    expect($this->account->fresh()->pending_plan_id)->toBe($targetPlan->id)
        ->and($this->account->fresh()->stripe_plan_schedule_id)->toBe('sub_sched_querubim');
});

test('a downgrade is blocked when the account has too many workspaces', function () {
    $currentPlan = $this->plans[Slug::Serafim->value];
    $this->account->update(['plan_id' => $currentPlan->id]);
    $this->subscription->update(['stripe_price' => 'price_serafim_monthly']);
    Workspace::factory()->create([
        'account_id' => $this->account->id,
        'user_id' => $this->owner->id,
    ]);

    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');
    $this->gateway->shouldNotReceive('swapNow');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Anjo->value])
        ->assertSessionHasErrors('plan');

    expect($this->account->fresh()->plan_id)->toBe($currentPlan->id)
        ->and($this->account->fresh()->pending_plan_id)->toBeNull();
});

test('a downgrade is blocked when a workspace has too many editors', function () {
    $currentPlan = $this->plans[Slug::Serafim->value];
    $this->account->update(['plan_id' => $currentPlan->id]);
    $this->subscription->update(['stripe_price' => 'price_serafim_monthly']);

    User::factory()->count(3)->create(['account_id' => $this->account->id])
        ->each(fn (User $user) => $this->workspace->members()->attach($user->id, membershipPivot('member')));

    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Anjo->value])
        ->assertSessionHasErrors('plan');

    expect($this->account->fresh()->pending_plan_id)->toBeNull();
});

test('upgrading replaces and cancels a pending downgrade', function () {
    $currentPlan = $this->plans[Slug::Querubim->value];
    $targetPlan = $this->plans[Slug::Serafim->value];
    $this->account->update([
        'plan_id' => $currentPlan->id,
        'pending_plan_id' => $this->plans[Slug::Anjo->value]->id,
        'pending_plan_effective_at' => now()->addMonth(),
        'stripe_plan_schedule_id' => 'sub_sched_anjo',
    ]);
    $this->subscription->update(['stripe_price' => 'price_querubim_monthly']);

    $this->gateway
        ->shouldReceive('cancelScheduledChange')
        ->once()
        ->withArgs(fn (Subscription $subscription, string $scheduleId): bool => $subscription->is($this->subscription)
            && $scheduleId === 'sub_sched_anjo');
    $this->gateway
        ->shouldReceive('swapNow')
        ->once()
        ->withArgs(fn (Subscription $subscription, Plan $plan, Interval $interval): bool => $subscription->is($this->subscription)
            && $plan->is($targetPlan)
            && $interval === Interval::Monthly);

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Serafim->value])
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHasNoErrors();

    $account = $this->account->fresh();

    expect($account->plan_id)->toBe($targetPlan->id)
        ->and($account->pending_plan_id)->toBeNull()
        ->and($account->stripe_plan_schedule_id)->toBeNull();
});

test('an owner can cancel a pending plan change', function () {
    $this->account->update([
        'pending_plan_id' => $this->plans[Slug::Anjo->value]->id,
        'pending_plan_effective_at' => now()->addMonth(),
        'stripe_plan_schedule_id' => 'sub_sched_anjo',
    ]);

    $this->gateway
        ->shouldReceive('cancelScheduledChange')
        ->once()
        ->withArgs(fn (Subscription $subscription, string $scheduleId): bool => $subscription->is($this->subscription)
            && $scheduleId === 'sub_sched_anjo');

    $this->actingAs($this->owner)
        ->delete(route('app.billing.cancel-plan-change'))
        ->assertRedirect(route('app.billing.index'))
        ->assertSessionHas('flash.success', __('billing.flash.plan_change_cancelled'));

    $account = $this->account->fresh();

    expect($account->pending_plan_id)->toBeNull()
        ->and($account->pending_plan_effective_at)->toBeNull()
        ->and($account->stripe_plan_schedule_id)->toBeNull();
});

test('the billing screen exposes the current plan choices and pending change', function () {
    $targetPlan = $this->plans[Slug::Querubim->value];
    $effectiveAt = now()->addMonth()->startOfSecond();
    $this->account->update([
        'pending_plan_id' => $targetPlan->id,
        'pending_plan_effective_at' => $effectiveAt,
        'stripe_plan_schedule_id' => 'sub_sched_querubim',
    ]);

    $this->actingAs($this->owner)
        ->get(route('app.billing.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/account/Billing', false)
            ->where('plan.slug', Slug::Anjo->value)
            ->where('plan.name', 'Anjo')
            ->where('plan.monthly_price_cents', 3900)
            ->has('plans', 3)
            ->where('pendingPlanChange.plan.slug', Slug::Querubim->value)
            ->where('pendingPlanChange.effectiveAt', $effectiveAt->toIso8601ZuluString('microsecond')));
});

test('a non-owner cannot change or cancel the account plan', function () {
    $member = User::factory()->create(['account_id' => $this->account->id]);
    $this->workspace->members()->attach($member->id, membershipPivot('member'));
    $member->update(['current_workspace_id' => $this->workspace->id]);

    $this->gateway->shouldNotReceive('swapNow');
    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');
    $this->gateway->shouldNotReceive('cancelScheduledChange');

    $this->actingAs($member)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertForbidden();
    $this->actingAs($member)
        ->delete(route('app.billing.cancel-plan-change'))
        ->assertForbidden();
});

test('an unavailable plan cannot be selected', function () {
    $this->plans[Slug::Querubim->value]->update(['stripe_monthly_price_id' => null]);

    $this->gateway->shouldNotReceive('swapNow');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertSessionHasErrors('plan');

    expect($this->account->fresh()->plan_id)->toBe($this->plans[Slug::Anjo->value]->id);
});

test('an annual subscriber cannot select a plan without a yearly price', function () {
    $currentPlan = $this->plans[Slug::Anjo->value];
    $targetPlan = $this->plans[Slug::Querubim->value];
    $currentPlan->update(['stripe_yearly_price_id' => 'price_anjo_yearly']);
    $this->subscription->update(['stripe_price' => 'price_anjo_yearly']);

    $this->gateway->shouldNotReceive('swapNow');
    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');
    $this->gateway->shouldNotReceive('cancelScheduledChange');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertSessionHasErrors('plan');

    expect($this->account->fresh()->plan_id)->toBe($currentPlan->id)
        ->and($this->account->fresh()->pending_plan_id)->toBeNull();
});

test('the plan change action rejects a target plan without the subscription interval price', function () {
    $currentPlan = $this->plans[Slug::Anjo->value];
    $targetPlan = $this->plans[Slug::Querubim->value];
    $currentPlan->update(['stripe_yearly_price_id' => 'price_anjo_yearly']);
    $this->subscription->update(['stripe_price' => 'price_anjo_yearly']);

    $this->gateway->shouldNotReceive('swapNow');
    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');
    $this->gateway->shouldNotReceive('cancelScheduledChange');

    $exception = null;

    try {
        app(ChangeAccountPlan::class)->execute($this->account, $targetPlan);
    } catch (ValidationException $validationException) {
        $exception = $validationException;
    }

    expect($exception)->toBeInstanceOf(ValidationException::class)
        ->and($exception?->errors())->toBe([
            'plan' => [__('billing.plan_change.unavailable')],
        ]);

    expect($this->account->fresh()->plan_id)->toBe($currentPlan->id);
});

test('the active plan cannot be selected again', function () {
    $this->gateway->shouldNotReceive('swapNow');
    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Anjo->value])
        ->assertSessionHasErrors('plan');
});

test('a concurrent plan change returns a validation error without calling Stripe', function () {
    $lock = Mockery::mock();
    $lock->shouldReceive('block')
        ->once()
        ->with(5, Mockery::type('Closure'))
        ->andThrow(new LockTimeoutException);

    Cache::shouldReceive('lock')
        ->once()
        ->with("billing:account:{$this->account->id}:plan-change", 120)
        ->andReturn($lock);

    $this->gateway->shouldNotReceive('swapNow');
    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');
    $this->gateway->shouldNotReceive('cancelScheduledChange');

    $exception = null;

    try {
        app(ChangeAccountPlan::class)->execute($this->account, $this->plans[Slug::Querubim->value]);
    } catch (ValidationException $validationException) {
        $exception = $validationException;
    }

    expect($exception)->toBeInstanceOf(ValidationException::class)
        ->and($exception?->errors())->toBe([
            'plan' => [__('billing.plan_change.in_progress')],
        ]);
});

test('plan changes redirect to the calendar in self hosted mode', function () {
    config()->set('trypost.self_hosted', true);

    $this->gateway->shouldNotReceive('swapNow');
    $this->gateway->shouldNotReceive('scheduleAtPeriodEnd');

    $this->actingAs($this->owner)
        ->post(route('app.billing.change-plan'), ['plan' => Slug::Querubim->value])
        ->assertRedirect(route('app.calendar'));
});
