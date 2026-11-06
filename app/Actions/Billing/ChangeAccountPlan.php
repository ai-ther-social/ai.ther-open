<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\SubscriptionPlanGateway;
use App\Enums\Billing\Interval;
use App\Enums\Billing\PlanChangeTiming;
use App\Models\Account;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\Billing\PlanEntitlements;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class ChangeAccountPlan
{
    public function __construct(private SubscriptionPlanGateway $gateway) {}

    public function execute(Account $account, Plan $targetPlan): PlanChangeTiming
    {
        return $this->withAccountLock(
            $account,
            fn (): PlanChangeTiming => $this->executeLocked($account, $targetPlan),
        );
    }

    private function executeLocked(Account $account, Plan $targetPlan): PlanChangeTiming
    {
        $account->refresh()->load(['plan', 'pendingPlan']);
        $currentPlan = $account->plan;
        $subscription = $this->activeSubscription($account);

        if (! $currentPlan || ! $currentPlan->slug->isLaunchTier()) {
            throw ValidationException::withMessages([
                'plan' => __('billing.plan_change.current_plan_missing'),
            ]);
        }

        $interval = $currentPlan->intervalFor($subscription->stripe_price);

        if ($targetPlan->priceIdFor($interval) === null) {
            throw ValidationException::withMessages([
                'plan' => __('billing.plan_change.unavailable'),
            ]);
        }

        if ($targetPlan->is($currentPlan)) {
            throw ValidationException::withMessages([
                'plan' => __('billing.plan_change.already_current'),
            ]);
        }

        if ($targetPlan->monthly_price_cents > $currentPlan->monthly_price_cents) {
            $this->cancelPendingChange($account, $subscription);
            $this->gateway->swapNow($subscription, $targetPlan, $interval);
            $this->storeImmediateChange($account, $targetPlan);

            return PlanChangeTiming::Immediate;
        }

        PlanEntitlements::assertCanDowngrade($account, $targetPlan);

        if ($account->pendingPlan?->is($targetPlan) && $account->stripe_plan_schedule_id) {
            return PlanChangeTiming::EndOfCycle;
        }

        $this->cancelPendingChange($account, $subscription);
        $scheduledChange = $this->gateway->scheduleAtPeriodEnd($subscription, $currentPlan, $targetPlan, $interval);

        try {
            $account->update([
                'pending_plan_id' => $targetPlan->id,
                'pending_plan_effective_at' => $scheduledChange->effectiveAt,
                'stripe_plan_schedule_id' => $scheduledChange->stripeScheduleId,
            ]);
        } catch (Throwable $exception) {
            $this->gateway->cancelScheduledChange($subscription, $scheduledChange->stripeScheduleId);

            throw $exception;
        }

        return PlanChangeTiming::EndOfCycle;
    }

    /**
     * Switch the subscription between monthly and yearly billing without
     * changing the plan. Returns false when the subscription is already on
     * the requested interval.
     */
    public function changeInterval(Account $account, Interval $interval): bool
    {
        return $this->withAccountLock(
            $account,
            fn (): bool => $this->changeIntervalLocked($account, $interval),
        );
    }

    private function changeIntervalLocked(Account $account, Interval $interval): bool
    {
        $account->refresh()->load(['plan', 'pendingPlan']);
        $currentPlan = $account->plan;
        $subscription = $this->activeSubscription($account);

        if (! $currentPlan || ! $currentPlan->slug->isLaunchTier()) {
            throw ValidationException::withMessages([
                'plan' => __('billing.plan_change.current_plan_missing'),
            ]);
        }

        if ($currentPlan->intervalFor($subscription->stripe_price) === $interval) {
            return false;
        }

        if ($currentPlan->priceIdFor($interval) === null) {
            throw ValidationException::withMessages([
                'plan' => __('billing.plan_change.unavailable'),
            ]);
        }

        $this->cancelPendingChange($account, $subscription);
        $this->gateway->swapNow($subscription, $currentPlan, $interval);

        return true;
    }

    public function cancel(Account $account): void
    {
        $this->withAccountLock($account, function () use ($account): void {
            $this->cancelLocked($account);
        });
    }

    private function cancelLocked(Account $account): void
    {
        $account->refresh();

        if (! $account->stripe_plan_schedule_id) {
            $this->clearPendingChange($account);

            return;
        }

        $this->cancelPendingChange($account, $this->activeSubscription($account));
    }

    private function activeSubscription(Account $account): Subscription
    {
        $subscription = $account->subscription(Account::SUBSCRIPTION_NAME);

        if (! $subscription || ! $account->subscribed(Account::SUBSCRIPTION_NAME)) {
            throw ValidationException::withMessages([
                'plan' => __('billing.plan_change.subscription_required'),
            ]);
        }

        return $subscription;
    }

    private function cancelPendingChange(Account $account, Subscription $subscription): void
    {
        if ($account->stripe_plan_schedule_id) {
            $this->gateway->cancelScheduledChange($subscription, $account->stripe_plan_schedule_id);
        }

        $this->clearPendingChange($account);
    }

    private function clearPendingChange(Account $account): void
    {
        $account->update([
            'pending_plan_id' => null,
            'pending_plan_effective_at' => null,
            'stripe_plan_schedule_id' => null,
        ]);

        $account->unsetRelation('pendingPlan');
    }

    private function storeImmediateChange(Account $account, Plan $targetPlan): void
    {
        $account->update([
            'plan_id' => $targetPlan->id,
            'pending_plan_id' => null,
            'pending_plan_effective_at' => null,
            'stripe_plan_schedule_id' => null,
        ]);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function withAccountLock(Account $account, callable $callback): mixed
    {
        try {
            return Cache::lock("billing:account:{$account->id}:plan-change", 120)
                ->block(5, $callback);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'plan' => __('billing.plan_change.in_progress'),
            ]);
        }
    }
}
