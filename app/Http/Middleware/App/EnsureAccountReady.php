<?php

declare(strict_types=1);

namespace App\Http\Middleware\App;

use App\Http\Controllers\Auth\Concerns\RedirectsToCheckout;
use App\Models\Account;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checkout comes before everything else in the app: an owner without app
 * access goes to `app.subscribe` (Checkout for the plan picked on pricing)
 * or pricing itself, and only a paying or trialing account gets in.
 *
 * A paying owner is deliberately not pushed into Welcome here: accounts from
 * before Welcome existed never answered it, and every one of them would land
 * in the questionnaire on their next visit. Only the post-checkout path
 * (Processing and `subscribe`) opens Welcome.
 */
class EnsureAccountReady
{
    use RedirectsToCheckout;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! config('trypost.self_hosted')) {
            $account = $user->account;

            if (! $account?->hasAppAccess()) {
                if ($account?->requiresPaymentRecovery()) {
                    // Members can't finish Welcome checkout — send them straight
                    // to the hold screen instead of hopping through persona.
                    if (! $user->isAccountOwner()) {
                        return redirect()->route('app.welcome.subscription-required');
                    }

                    // Grace has expired: only Billing/Portal stay reachable so
                    // the owner can recover the payment.
                    if ($request->routeIs('app.billing.index', 'app.billing.portal')) {
                        return $next($request);
                    }

                    return redirect()->route('app.billing.index');
                }

                // Historical subscribers keep read-only access until they
                // resubscribe — mutation attempts below fall through to checkout.
                if ($request->isMethodSafe() && ($account?->subscriptions()->exists() || $account?->annualPayments()->exists())) {
                    if ($request->routeIs('app.calendar') && $user->isAccountOwner()) {
                        $lastAnnualPayment = $account->annualPayments()
                            ->whereIn('status', ['paid', 'refunded'])
                            ->latest('paid_at')
                            ->first();
                        $subscription = $account->subscription(Account::SUBSCRIPTION_NAME);

                        if ($subscription && $lastAnnualPayment?->paid_at?->lt($subscription->created_at)) {
                            $lastAnnualPayment = null;
                        }

                        return redirect()->route('app.billing.index', $lastAnnualPayment
                            ? ['interval' => 'yearly']
                            : []);
                    }

                    return $next($request);
                }

                if (! $user->isAccountOwner()) {
                    return redirect()->route('app.welcome.subscription-required');
                }

                return $this->checkoutRedirect($request);
            }
        }

        return $next($request);
    }
}
