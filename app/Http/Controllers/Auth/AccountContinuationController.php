<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\Plan\Slug;
use App\Http\Controllers\Auth\Concerns\PreservesSelectedInterval;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Stripe\Subscription as StripeSubscription;

class AccountContinuationController extends Controller
{
    use PreservesSelectedInterval;

    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        $account = $user->accountOrFail();

        if (! $user->isAccountOwner() || $account->hasAppAccess()) {
            return redirect()->route('app.home');
        }

        if ($request->filled('interval')) {
            $this->storeSelectedInterval($request);
        }

        $requestedPlan = Slug::tryFrom($request->string('plan')->toString());
        $plan = $requestedPlan?->isLaunchTier() === true
            ? Plan::query()->active()->where('slug', $requestedPlan)->first()
            : null;
        $plan ??= $account->plan?->slug->isLaunchTier() === true
            ? $account->plan
            : Plan::query()->where('slug', Slug::default())->firstOrFail();

        if ($this->isFirstSubscriptionAttempt($account) && ! $account->plan?->is($plan)) {
            $account->update(['plan_id' => $plan->id]);
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if ($this->shouldChooseAnnualPaymentMethod()) {
            return redirect()->route('home', $this->selectedIntervalParameter());
        }

        return redirect()->route('app.subscribe', array_merge(
            ['plan' => $plan->slug->value],
            $this->selectedIntervalParameter(),
        ));
    }

    private function isFirstSubscriptionAttempt(Account $account): bool
    {
        return ! $account->subscriptions()
            ->whereNotIn('stripe_status', [
                StripeSubscription::STATUS_INCOMPLETE,
                StripeSubscription::STATUS_INCOMPLETE_EXPIRED,
            ])
            ->exists();
    }
}
