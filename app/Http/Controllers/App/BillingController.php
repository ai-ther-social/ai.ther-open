<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Billing\ChangeAccountPlan;
use App\Actions\Billing\ListAccountCards;
use App\Actions\Billing\ShowSubscriptionDiscount;
use App\Actions\Billing\StartGenericTrial;
use App\Actions\Billing\StartSubscriptionCheckout;
use App\Enums\Billing\CheckoutOrigin;
use App\Enums\Billing\Interval;
use App\Enums\Billing\PlanChangeTiming;
use App\Enums\Plan\Slug;
use App\Enums\PostHog\CheckoutEvent;
use App\Http\Requests\App\Billing\ChangePlanRequest;
use App\Http\Requests\Billing\BillingAddressRequest;
use App\Http\Resources\App\InvoiceResource;
use App\Models\Account;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\SaveBillingAddress;
use App\Services\Billing\ZipCodeLookup;
use App\Services\PostHogService;
use App\Support\Billing\AnnualCheckout;
use App\Support\WelcomeProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\Subscription as StripeSubscription;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BillingController extends Controller
{
    public function subscribe(
        Request $request,
        StartSubscriptionCheckout $checkout,
        PostHogService $postHog,
    ): SymfonyResponse|RedirectResponse {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $user = $request->user();
        $account = $user->accountOrFail();

        abort_unless($user->isAccountOwner(), SymfonyResponse::HTTP_FORBIDDEN);

        // Welcome decides between the questionnaire, onboarding and the
        // calendar. It only sends back here without access, so the two
        // can't bounce between each other.
        if ($account->hasAppAccess()) {
            return redirect()->route('app.welcome');
        }

        $manualMethod = $request->string('method')->toString();

        if ($manualMethod !== '') {
            abort_unless(config('trypost.billing.annual_manual_checkout'), SymfonyResponse::HTTP_NOT_FOUND);
            abort_unless(in_array($manualMethod, ['pix', 'boleto'], true), SymfonyResponse::HTTP_UNPROCESSABLE_ENTITY);
            abort_unless($request->string('interval')->toString() === Interval::Yearly->value, SymfonyResponse::HTTP_UNPROCESSABLE_ENTITY);
            abort_if($account->subscriptions()->whereIn('stripe_status', ['active', 'trialing', 'past_due', 'unpaid'])->exists(), SymfonyResponse::HTTP_CONFLICT);
        }

        $requestedPlan = Slug::tryFrom($request->string('plan')->toString());

        if ($requestedPlan?->isLaunchTier() !== true) {
            return redirect()->route('app.billing.index', $request->only('interval'));
        }

        $interval = Interval::tryFrom($request->string('interval')->toString()) ?? Interval::default();
        $plan = Plan::query()
            ->active()
            ->where('slug', $requestedPlan)
            ->firstOrFail();

        if ($manualMethod !== '') {
            $checkoutUrl = app(AnnualCheckout::class)->start($account, $plan, $manualMethod);

            return Inertia::location($checkoutUrl);
        }

        abort_if(
            $account->annualPayments()->where('status', 'pending')->exists(),
            SymfonyResponse::HTTP_CONFLICT,
            'Complete or wait for the pending annual payment before starting a subscription.',
        );

        $isFirstSubscriptionAttempt = ! $account->subscriptions()
            ->whereNotIn('stripe_status', [
                StripeSubscription::STATUS_INCOMPLETE,
                StripeSubscription::STATUS_INCOMPLETE_EXPIRED,
            ])
            ->exists();

        if ($isFirstSubscriptionAttempt && ! $account->plan?->is($plan)) {
            $account->update(['plan_id' => $plan->id]);
        }

        $priceId = $interval === Interval::Yearly
            ? $plan->stripe_yearly_price_id
            : $plan->stripe_monthly_price_id;
        abort_if(
            $priceId === null,
            SymfonyResponse::HTTP_SERVICE_UNAVAILABLE,
            $interval === Interval::Yearly ? 'Yearly price is not configured.' : 'Monthly price is not configured.',
        );

        rescue(function () use ($postHog, $user, $account, $plan, $interval): void {
            $postHog->capture(
                (string) $user->id,
                CheckoutEvent::Started->value,
                ['plan_name' => $plan->name, 'interval' => $interval->value],
                $account,
            );
        });

        $offer = $account->currentOffer();

        // An offer that needs no card starts its trial in the app instead
        // of at Stripe, as the Welcome plan step used to.
        if ($offer?->startsWithoutCard()) {
            StartGenericTrial::execute($user, $plan, $offer);

            return redirect()->route('app.billing.processing', ['from' => CheckoutOrigin::Welcome->value]);
        }

        // The first purchase returns through Processing to Welcome, not to
        // the billing settings.
        return $checkout->redirect(
            $account,
            $priceId,
            route('app.billing.index'),
            $plan,
            $offer,
            CheckoutOrigin::Welcome,
        );
    }

    public function billingAddress(
        BillingAddressRequest $request,
        SaveBillingAddress $save,
        ZipCodeLookup $zipCodes,
    ): JsonResponse {
        if ($request->string('lookup')->toString() === '1') {
            $zipcode = $request->string('zipcode')->toString();
            $found = $zipCodes->lookup($zipcode);

            if ($found === null) {
                return response()->json(['message' => 'CEP not found.'], SymfonyResponse::HTTP_UNPROCESSABLE_ENTITY);
            }

            return response()->json($found);
        }

        $account = $save->handle($request->user()->accountOrFail(), $request->validated());

        return response()->json(['saved' => true, 'state' => $account->billing_state]);
    }

    public function processing(Request $request): Response|RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $user = $request->user();
        $account = $user->accountOrFail();

        $sessionId = $request->string('session_id')->toString();
        $paymentId = $request->string('payment_id')->toString();

        $annualPayment = $sessionId !== ''
            ? $account->annualPayments()->where('stripe_checkout_session_id', $sessionId)->first()
            : ($paymentId !== ''
                ? $account->annualPayments()->whereKey($paymentId)->first()
                : null);
        $subscriptionActive = $annualPayment
            ? $annualPayment->status === 'paid' && $annualPayment->access_ends_at?->isFuture()
            : $account->subscribed(Account::SUBSCRIPTION_NAME);

        // A checkout opened from billing comes back to billing and is only
        // ready once the local plan matches the new subscription; one opened
        // from Welcome is ready as soon as the account can enter the app.
        $returnsToBilling = $request->query('from') === CheckoutOrigin::Billing->value;

        return Inertia::render('billing/Processing', [
            'ready' => $returnsToBilling ? $account->planMatchesSubscription() : $account->hasAppAccess(),
            'returnsToBilling' => $returnsToBilling,
            'subscriptionActive' => $subscriptionActive,
            'nextUrl' => $this->afterCheckoutUrl($user, $account, $returnsToBilling),
            'annualPaymentStatus' => $annualPayment?->status,
            'annualAccessEndsAt' => $annualPayment?->access_ends_at,
        ]);
    }

    public function index(Request $request): Response|RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $account = $request->user()->accountOrFail();

        abort_unless($request->user()->isAccountOwner(), SymfonyResponse::HTTP_FORBIDDEN);

        $account->refresh()->load(['plan', 'pendingPlan']);
        $subscription = $account->subscription(Account::SUBSCRIPTION_NAME);
        $plans = Plan::query()
            ->active()
            ->orderBy('sort')
            ->get([
                'slug',
                'name',
                'monthly_price_cents',
                'annual_price_cents',
                'stripe_yearly_price_id',
                'workspace_limit',
                'editor_limit',
                'monthly_content_limit',
                'monthly_credits_limit',
                'monthly_publication_credits_limit',
                'is_recommended',
            ]);
        $focusedPlanSlug = $request->string('plan')->toString();

        $annualPayment = $account->activeAnnualPayment();
        $lastAnnualPayment = $account->annualPayments()
            ->whereIn('status', ['paid', 'refunded'])->latest('paid_at')->first();

        if ($subscription && $lastAnnualPayment?->paid_at?->lt($subscription->created_at)) {
            $lastAnnualPayment = null;
        }

        $hasSubscription = $account->hasActiveSubscription();
        $validSubscription = $account->validSubscription();
        $billingInterval = null;

        if ($validSubscription && $hasSubscription && ! $annualPayment && $validSubscription->stripe_price) {
            if ($validSubscription->stripe_price === $account->plan?->stripe_yearly_price_id) {
                $billingInterval = 'yearly';
            } elseif ($validSubscription->stripe_price === $account->plan?->stripe_monthly_price_id) {
                $billingInterval = 'monthly';
            }
        }

        return Inertia::render('settings/account/Billing', [
            'hasSubscription' => $hasSubscription,
            'paymentRecoveryRequired' => $account->requiresPaymentRecovery(),
            'billingInterval' => $billingInterval,
            'annualPayment' => $annualPayment?->only(['method', 'amount_cents', 'access_ends_at']),
            'lastAnnualPayment' => $lastAnnualPayment?->only(['method', 'status', 'amount_cents', 'access_ends_at']),
            'annualManualCheckout' => (bool) config('trypost.billing.annual_manual_checkout'),
            'onGracePeriod' => $validSubscription?->onGracePeriod() ?? false,
            'onTrial' => $account->isOnTrial(),
            'trialEndsAt' => $account->activeTrialEndsAt(),
            'subscription' => $validSubscription?->only([
                'stripe_status',
                'ends_at',
            ]),
            'plan' => $account->plan?->only([
                'slug',
                'name',
                'monthly_price_cents',
                'annual_price_cents',
                'annual_available',
            ]),
            'plans' => $plans,
            'focusedPlanSlug' => $plans->contains(
                fn (Plan $plan): bool => $plan->slug->value === $focusedPlanSlug
            ) ? $focusedPlanSlug : null,
            'pendingPlanChange' => $account->pendingPlan ? [
                'plan' => $account->pendingPlan->only([
                    'slug',
                    'name',
                    'monthly_price_cents',
                    'annual_price_cents',
                ]),
                'effectiveAt' => $account->pending_plan_effective_at,
            ] : null,
            'workspaceCount' => $account->workspaces()->count(),
            // A page at a time: the invoices tab loads the next cursor without
            // recomputing the cards or the discount, which cost a Stripe call.
            'invoices' => Inertia::scroll(fn () => InvoiceResource::collection(
                $account->cursorPaginateInvoices(
                    (int) config('app.pagination.default'),
                    ['status' => 'paid'],
                ),
            ))->matchOn('data.id'),
            'defaultPaymentMethod' => fn (): ?array => $validSubscription && ($hasSubscription || $account->requiresPaymentRecovery()) && ! $annualPayment
                ? $account->displayablePaymentMethod()
                : null,
            'paymentMethods' => fn (): array => ListAccountCards::execute($account, $validSubscription),
            'discount' => fn (): ?array => ShowSubscriptionDiscount::execute($account, $validSubscription),
        ]);
    }

    public function changePlan(
        ChangePlanRequest $request,
        ChangeAccountPlan $changePlan,
        StartSubscriptionCheckout $checkout,
    ): SymfonyResponse|RedirectResponse {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $account = $request->user()->accountOrFail();
        abort_if($account->activeAnnualPayment(), SymfonyResponse::HTTP_CONFLICT);

        $planId = $request->string('plan_id')->toString();

        $targetPlan = filled($planId)
            ? Plan::query()->active()->findOrFail($planId)
            : Plan::query()->active()->where('slug', $request->string('plan')->toString())->firstOrFail();

        $interval = $request->filled('interval')
            ? Interval::from($request->string('interval')->toString())
            : ($account->plan?->intervalFor(
                $account->subscription(Account::SUBSCRIPTION_NAME)?->stripe_price,
            ) ?? Interval::default());

        // No subscription yet: a generic trial subscribes through Checkout on
        // the picked plan, and an account with neither trial nor subscription
        // has nothing to change and goes back to the plan step.
        if (! $account->subscribed(Account::SUBSCRIPTION_NAME)) {
            if (! $account->onGenericTrial()) {
                return redirect()->route('app.subscribe', [
                    'plan' => $targetPlan->slug->value,
                    'interval' => $interval->value,
                ]);
            }

            $priceId = $interval->priceIdFor($targetPlan);

            abort_if(blank($priceId), SymfonyResponse::HTTP_UNPROCESSABLE_ENTITY, 'No price configured for this interval');

            return $checkout->redirect(
                $account,
                $priceId,
                route('app.billing.index'),
                $targetPlan,
                $account->currentOffer(),
                CheckoutOrigin::Billing,
            );
        }

        $timing = $changePlan->execute($account, $targetPlan);

        $message = $timing === PlanChangeTiming::Immediate
            ? __('billing.flash.plan_changed', ['plan' => $targetPlan->name])
            : __('billing.flash.plan_change_scheduled', ['plan' => $targetPlan->name]);

        return redirect()->route('app.billing.index')->with('flash.success', $message);
    }

    /**
     * Subscribe now on billing: a generic trial subscribes to its plan's
     * monthly price, with any coupon offer the owner claimed meanwhile.
     */
    public function checkout(Request $request, StartSubscriptionCheckout $checkout): SymfonyResponse|RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $user = $request->user();
        $account = $user->accountOrFail();

        if (! $user->isAccountOwner()) {
            return back()->with('flash.error', __('billing.flash.cannot_manage'));
        }

        $plan = Plan::query()->active()->find($account->plan_id);
        $priceId = $plan?->stripe_monthly_price_id;

        if ($account->subscribed(Account::SUBSCRIPTION_NAME) || blank($plan) || blank($priceId)) {
            return redirect()->route('app.billing.index');
        }

        return $checkout->redirect(
            $account,
            $priceId,
            route('app.billing.index'),
            $plan,
            $account->currentOffer(),
            CheckoutOrigin::Billing,
        );
    }

    public function cancelPlanChange(Request $request, ChangeAccountPlan $changePlan): RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $account = $request->user()->accountOrFail();
        Gate::authorize('swapPlan', $account);
        abort_if($account->activeAnnualPayment(), SymfonyResponse::HTTP_CONFLICT);
        $changePlan->cancel($account);

        return redirect()->route('app.billing.index')
            ->with('flash.success', __('billing.flash.plan_change_cancelled'));
    }

    public function portal(Request $request): RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $account = $request->user()->account;

        abort_unless($request->user()->isAccountOwner(), SymfonyResponse::HTTP_FORBIDDEN);

        return $account->redirectToBillingPortal(
            route('app.billing.index')
        );
    }

    /**
     * Where Processing goes once the purchase settles: back to billing for a
     * checkout opened there, otherwise to Welcome while the owner still has
     * questions to answer, then the onboarding, then the calendar.
     */
    private function afterCheckoutUrl(User $user, Account $account, bool $returnsToBilling): string
    {
        if ($returnsToBilling) {
            return route('app.billing.index');
        }

        if (WelcomeProgress::isPending($user)) {
            return route('app.welcome');
        }

        if ($user->isAccountOwner() && $account->isOnboardingOpen()) {
            return route('app.onboarding');
        }

        return route('app.calendar');
    }
}
