<?php

declare(strict_types=1);

namespace App\Http\Resources\App\HandleInertiaRequests;

use App\Enums\Billing\Interval;
use App\Models\Account;
use App\Models\Plan;

class AuthPlanResource
{
    /**
     * @return array<string, mixed>
     */
    public static function make(Account $account, Plan $plan): array
    {
        $subscription = $account->subscription(Account::SUBSCRIPTION_NAME);
        $interval = $account->activeAnnualPayment()
            ? Interval::Yearly->value
            : $plan->intervalFor($subscription?->stripe_price)->value;
        $nextPlan = Plan::query()
            ->active()
            ->where('sort', '>', $plan->sort)
            ->orderBy('sort')
            ->first(['slug', 'name']);

        return [
            'id' => $plan->id,
            'slug' => $plan->slug->value,
            'name' => $plan->name,
            'interval' => $interval,
            'next' => $nextPlan ? [
                'slug' => $nextPlan->slug->value,
                'name' => $nextPlan->name,
            ] : null,
        ];
    }
}
