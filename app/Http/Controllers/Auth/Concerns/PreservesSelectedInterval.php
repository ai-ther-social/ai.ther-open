<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth\Concerns;

use App\Enums\Billing\Interval;
use Illuminate\Http\Request;

trait PreservesSelectedInterval
{
    private const INTERVAL_SESSION_KEY = 'selected_billing_interval';

    private function storeSelectedInterval(Request $request): Interval
    {
        $selectedInterval = $this->resolveSelectedInterval($request->string('interval')->toString());

        $request->session()->put(self::INTERVAL_SESSION_KEY, $selectedInterval->value);

        return $selectedInterval;
    }

    private function selectedInterval(): Interval
    {
        return $this->resolveSelectedInterval((string) session(self::INTERVAL_SESSION_KEY));
    }

    private function hasSelectedInterval(): bool
    {
        return session()->has(self::INTERVAL_SESSION_KEY);
    }

    private function forgetSelectedInterval(): void
    {
        session()->forget(self::INTERVAL_SESSION_KEY);
    }

    /**
     * Query parameters carrying the selected interval to the plan-selection
     * entry points. Absent when the visitor never chose one, so the default
     * monthly checkout stays implicit.
     *
     * @return array<string, string>
     */
    private function selectedIntervalParameter(): array
    {
        return $this->hasSelectedInterval()
            ? ['interval' => $this->selectedInterval()->value]
            : [];
    }

    private function shouldChooseAnnualPaymentMethod(): bool
    {
        return (bool) config('trypost.billing.annual_manual_checkout')
            && $this->hasSelectedInterval()
            && $this->selectedInterval() === Interval::Yearly;
    }

    private function resolveSelectedInterval(string $value): Interval
    {
        return Interval::tryFrom($value) ?? Interval::default();
    }
}
