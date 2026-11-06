<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth\Concerns;

use App\Enums\Plan\Slug;
use Illuminate\Http\Request;

trait PreservesSelectedPlan
{
    private const SESSION_KEY = 'selected_plan_slug';

    private function storeSelectedPlan(Request $request): Slug
    {
        $selectedPlan = $this->resolveSelectedPlan($request->string('plan')->toString());

        $request->session()->put(self::SESSION_KEY, $selectedPlan->value);

        return $selectedPlan;
    }

    private function selectedPlan(?Slug $default = null): Slug
    {
        return $this->resolveSelectedPlan((string) session(self::SESSION_KEY), $default);
    }

    private function hasSelectedPlan(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    private function forgetSelectedPlan(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    private function resolveSelectedPlan(?string $value, ?Slug $default = null): Slug
    {
        $selectedPlan = Slug::tryFrom((string) $value);

        return $selectedPlan?->isLaunchTier() === true
            ? $selectedPlan
            : ($default ?? Slug::default());
    }
}
