<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth\Concerns;

use App\Enums\Billing\Interval;
use Illuminate\Http\Request;

trait PreservesSelectedInterval
{
    private const string SELECTED_INTERVAL_SESSION_KEY = 'selected_billing_interval';

    private function storeSelectedInterval(Request $request, bool $forgetWhenMissing = false): void
    {
        if (! $request->filled('interval')) {
            if ($forgetWhenMissing) {
                $request->session()->forget(self::SELECTED_INTERVAL_SESSION_KEY);
            }

            return;
        }

        $interval = Interval::tryFrom((string) $request->input('interval'));

        if ($interval !== null) {
            $request->session()->put(self::SELECTED_INTERVAL_SESSION_KEY, $interval->value);

            return;
        }

        $request->session()->forget(self::SELECTED_INTERVAL_SESSION_KEY);
    }

    private function selectedInterval(?Request $request = null): ?Interval
    {
        if ($request !== null && $request->filled('interval')) {
            $queryInterval = Interval::tryFrom((string) $request->query('interval'));

            if ($queryInterval !== null) {
                return $queryInterval;
            }
        }

        $value = ($request?->session() ?? session())->get(self::SELECTED_INTERVAL_SESSION_KEY);

        return is_string($value) ? Interval::tryFrom($value) : null;
    }

    private function forgetSelectedInterval(?Request $request = null): void
    {
        ($request?->session() ?? session())->forget(self::SELECTED_INTERVAL_SESSION_KEY);
    }
}
