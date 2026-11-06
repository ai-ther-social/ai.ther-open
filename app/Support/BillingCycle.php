<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Account;
use App\Models\AiUsageLog;
use App\Support\Billing\PlanEntitlements;
use Carbon\CarbonImmutable;
use Laravel\Cashier\Subscription;

/**
 * Resolves an account's current AI credit cycle: the allotment it is entitled to
 * and the time window usage is measured against. The window follows the Stripe
 * billing cycle, anchored on the subscription date. Launch allowances always
 * renew monthly, including when annual billing is introduced later.
 */
class BillingCycle
{
    /** @var array{0: CarbonImmutable, 1: CarbonImmutable}|null */
    private ?array $window = null;

    private ?Subscription $subscription = null;

    private bool $subscriptionResolved = false;

    private function __construct(private readonly Account $account) {}

    public static function for(Account $account): self
    {
        return new self($account);
    }

    public function intervalMonths(): int
    {
        return 1;
    }

    public function creditAllotment(): int
    {
        // No plan means the entry tier (see PlanEntitlements::effectivePlan),
        // so the account gets its AI credits instead of a zero allowance.
        $base = (int) PlanEntitlements::effectivePlan($this->account)->monthly_credits_limit;

        return $base;
    }

    public function usedCredits(): int
    {
        return AiUsageLog::creditsUsedBetween(
            (string) $this->account->id,
            $this->periodStart(),
            $this->periodEnd(),
        );
    }

    public function periodStart(): CarbonImmutable
    {
        return $this->window()[0];
    }

    public function periodEnd(): CarbonImmutable
    {
        return $this->window()[1];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function window(): array
    {
        return $this->window ??= $this->computeWindow();
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function computeWindow(): array
    {
        $subscription = $this->account->activeAnnualPayment() ? null : $this->subscription();

        if ($subscription !== null && $subscription->onTrial()) {
            return [
                CarbonImmutable::parse($subscription->created_at),
                CarbonImmutable::parse($subscription->trial_ends_at),
            ];
        }

        $anchor = $this->anchor();
        $now = CarbonImmutable::now();
        $step = $this->intervalMonths();

        $periods = 0;

        while ($anchor->addMonthsNoOverflow(($periods + 1) * $step)->lessThanOrEqualTo($now)) {
            $periods++;
        }

        return [
            $anchor->addMonthsNoOverflow($periods * $step),
            $anchor->addMonthsNoOverflow(($periods + 1) * $step),
        ];
    }

    private function anchor(): CarbonImmutable
    {
        $subscription = $this->account->activeAnnualPayment() ? null : $this->subscription();

        $anchor = $subscription?->trial_ends_at
            ?? $subscription?->created_at
            ?? $this->account->activeAnnualPayment()?->paid_at
            ?? $this->account->created_at
            ?? CarbonImmutable::now();

        return CarbonImmutable::parse($anchor);
    }

    private function subscription(): ?Subscription
    {
        if (! $this->subscriptionResolved) {
            $this->subscription = $this->account->subscription(Account::SUBSCRIPTION_NAME);
            $this->subscriptionResolved = true;
        }

        return $this->subscription;
    }
}
