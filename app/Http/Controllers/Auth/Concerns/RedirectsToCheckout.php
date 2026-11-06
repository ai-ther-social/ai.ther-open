<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth\Concerns;

use App\Enums\Plan\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where an owner without app access goes: Checkout comes before Welcome and
 * the app. Shared by EnsureAccountReady and WelcomeController so the two
 * cannot drift apart.
 *
 * Neither destination sends a payer-less owner back into the app or Welcome
 * (`subscribe` opens Stripe, pricing is marketing), which is what keeps the
 * gate from looping.
 */
trait RedirectsToCheckout
{
    use PreservesSelectedInterval, PreservesSelectedPlan;

    private function checkoutRedirect(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        $plan = $this->planForCheckout($request);

        // No plan yet: pricing is where the visitor picks one.
        if ($plan === null) {
            return redirect()->route('home', $this->selectedIntervalParameter());
        }

        return redirect()->route('app.subscribe', array_merge(
            ['plan' => $plan->value],
            $this->selectedIntervalParameter(),
        ));
    }

    /**
     * The launch plan being checked out: `?plan=` wins when it is one of
     * ours, otherwise the plan picked on pricing. Null means the visitor never
     * chose one, so checkout must go through pricing first.
     */
    private function planForCheckout(Request $request): ?Slug
    {
        $requested = Slug::tryFrom($request->string('plan')->toString());

        if ($requested?->isLaunchTier() === true) {
            return $requested;
        }

        return $this->hasSelectedPlan() ? $this->selectedPlan() : null;
    }
}
