<?php

declare(strict_types=1);

namespace App\Contracts\Billing;

use App\Enums\Billing\Interval;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\Billing\ScheduledPlanChange;

interface SubscriptionPlanGateway
{
    public function swapNow(Subscription $subscription, Plan $targetPlan, Interval $interval): void;

    public function scheduleAtPeriodEnd(
        Subscription $subscription,
        Plan $currentPlan,
        Plan $targetPlan,
        Interval $interval,
    ): ScheduledPlanChange;

    public function cancelScheduledChange(Subscription $subscription, string $scheduleId): void;
}
