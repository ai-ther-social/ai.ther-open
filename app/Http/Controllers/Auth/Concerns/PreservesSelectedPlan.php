<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth\Concerns;

use App\Enums\Plan\Slug;
use Illuminate\Http\Request;

trait PreservesSelectedPlan
{
    private const string SELECTED_PLAN_SESSION_KEY = 'selected_plan_slug';

    private function storeSelectedPlan(Request $request, bool $forgetWhenMissing = false): void
    {
        if (! $request->filled('plan')) {
            if ($forgetWhenMissing) {
                $request->session()->forget(self::SELECTED_PLAN_SESSION_KEY);
            }

            return;
        }

        $slug = Slug::tryFrom((string) $request->input('plan'));

        if ($slug !== null && $slug->isLaunchTier()) {
            $request->session()->put(self::SELECTED_PLAN_SESSION_KEY, $slug->value);

            return;
        }

        $request->session()->forget(self::SELECTED_PLAN_SESSION_KEY);
    }

    private function selectedPlan(?Request $request = null): ?Slug
    {
        if ($request !== null && $request->filled('plan')) {
            $querySlug = Slug::tryFrom((string) $request->query('plan'));

            if ($querySlug !== null && $querySlug->isLaunchTier()) {
                return $querySlug;
            }
        }

        $value = ($request?->session() ?? session())->get(self::SELECTED_PLAN_SESSION_KEY);

        if (! is_string($value)) {
            return null;
        }

        $slug = Slug::tryFrom($value);

        return $slug !== null && $slug->isLaunchTier() ? $slug : null;
    }

    private function forgetSelectedPlan(?Request $request = null): void
    {
        ($request?->session() ?? session())->forget(self::SELECTED_PLAN_SESSION_KEY);
    }
}
