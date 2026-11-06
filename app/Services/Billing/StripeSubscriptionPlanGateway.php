<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Contracts\Billing\SubscriptionPlanGateway;
use App\Enums\Billing\Interval;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\Billing\ScheduledPlanChange;
use Carbon\CarbonImmutable;
use RuntimeException;
use Throwable;

final class StripeSubscriptionPlanGateway implements SubscriptionPlanGateway
{
    public function swapNow(Subscription $subscription, Plan $targetPlan, Interval $interval): void
    {
        $priceId = $this->priceId($targetPlan, $interval);

        $subscription->swap($priceId);
    }

    public function scheduleAtPeriodEnd(
        Subscription $subscription,
        Plan $currentPlan,
        Plan $targetPlan,
        Interval $interval,
    ): ScheduledPlanChange {
        $stripe = $subscription->owner->stripe();
        $schedule = $stripe->subscriptionSchedules->create([
            'from_subscription' => $subscription->stripe_id,
            'metadata' => [
                'aither_current_plan' => $currentPlan->slug->value,
                'aither_target_plan' => $targetPlan->slug->value,
            ],
        ]);

        try {
            $currentPhase = $schedule->phases->first();

            if (! $currentPhase || ! $currentPhase->end_date) {
                throw new RuntimeException('Stripe did not return the current subscription schedule phase.');
            }

            $effectiveAt = CarbonImmutable::createFromTimestampUTC((int) $currentPhase->end_date);
            $currentPriceId = $subscription->stripe_price ?? $this->priceId($currentPlan, $interval);
            $quantity = max(1, (int) ($subscription->quantity ?? 1));
            $discounts = $this->discountsForPhase($currentPhase);

            $stripe->subscriptionSchedules->update($schedule->id, [
                'end_behavior' => 'release',
                'phases' => [
                    $this->phase(
                        priceId: $currentPriceId,
                        quantity: $quantity,
                        startDate: (int) $currentPhase->start_date,
                        endDate: (int) $currentPhase->end_date,
                        discounts: $discounts,
                        trialEnd: $currentPhase->trial_end ? (int) $currentPhase->trial_end : null,
                    ),
                    $this->phase(
                        priceId: $this->priceId($targetPlan, $interval),
                        quantity: $quantity,
                        startDate: (int) $currentPhase->end_date,
                        iterations: 1,
                        discounts: $discounts,
                    ),
                ],
            ]);

            return new ScheduledPlanChange(
                stripeScheduleId: $schedule->id,
                effectiveAt: $effectiveAt,
            );
        } catch (Throwable $exception) {
            $stripe->subscriptionSchedules->release($schedule->id);

            throw $exception;
        }
    }

    public function cancelScheduledChange(Subscription $subscription, string $scheduleId): void
    {
        $subscription->owner->stripe()->subscriptionSchedules->release($scheduleId);
    }

    private function priceId(Plan $plan, Interval $interval): string
    {
        return $plan->priceIdFor($interval)
            ?? throw new RuntimeException(
                ucfirst($interval->value)." Stripe price is not configured for {$plan->name}."
            );
    }

    /**
     * @param  array<int, array{discount: string}>  $discounts
     * @return array<string, mixed>
     */
    private function phase(
        string $priceId,
        int $quantity,
        int $startDate,
        ?int $endDate = null,
        ?int $iterations = null,
        array $discounts = [],
        ?int $trialEnd = null,
    ): array {
        $phase = [
            'items' => [[
                'price' => $priceId,
                'quantity' => $quantity,
            ]],
            'start_date' => $startDate,
            'proration_behavior' => 'none',
        ];

        if ($endDate !== null) {
            $phase['end_date'] = $endDate;
        }

        if ($iterations !== null) {
            $phase['iterations'] = $iterations;
        }

        if ($discounts !== []) {
            $phase['discounts'] = $discounts;
        }

        if ($trialEnd !== null && $trialEnd > now()->getTimestamp()) {
            $phase['trial_end'] = $trialEnd;
        }

        return $phase;
    }

    /**
     * @return array<int, array{discount: string}>
     */
    private function discountsForPhase(object $phase): array
    {
        $discounts = [];

        foreach ($phase->discounts ?? [] as $discount) {
            $discountId = is_string($discount) ? $discount : ($discount->id ?? null);

            if ($discountId) {
                $discounts[] = ['discount' => $discountId];
            }
        }

        return $discounts;
    }
}
