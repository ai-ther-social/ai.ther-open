<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\Billing\CheckoutOrigin;
use App\Enums\Billing\Interval;
use App\Enums\PostHog\CheckoutEvent;
use App\Jobs\PostHog\CaptureAccountEvent;
use App\Models\Account;
use App\Models\Offer;
use App\Models\Plan;
use App\Services\PostHogService;
use App\Support\Billing\ConfigureSubscriptionCheckout;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class StartSubscriptionCheckout
{
    public function redirect(Account $account, string $priceId, string $cancelUrl, ?Plan $plan = null, ?Offer $offer = null, CheckoutOrigin $origin = CheckoutOrigin::Welcome): Response
    {
        // A leftover Workspaces row (unpaid/canceled without `deleted`) would
        // let Processing treat auth.plan as checkout-complete and skip the wait.
        if (filled($account->plan_id) && ! $account->onGenericTrial()) {
            $account->update(['plan_id' => null]);
        }

        $account->syncOrCreateStripeCustomer();

        $subscription = $account->newSubscription(Account::SUBSCRIPTION_NAME, $priceId);

        $offer = $this->qualifiesForOffer($plan, $priceId) ? $offer : null;

        // One discount per Checkout session, so exactly one program may own
        // it. A claimed marketing offer is the campaign the visitor explicitly
        // opted into and it owns the whole checkout decision (coupon, trial,
        // promotion-code field); the standing Founder coupon only applies when
        // no offer qualifies. The Founder reservation is not created in that
        // case, so a checkout never burns a spot on a discount it will not use.
        $founderCouponId = blank($offer) && filled($plan) && $plan->stripe_monthly_price_id === $priceId
            ? null
            : null;

        $offerMetadata = array_filter([
            ConfigureSubscriptionCheckout::OFFER_METADATA_KEY => $offer?->id,
            ConfigureSubscriptionCheckout::OFFER_SLUG_METADATA_KEY => $offer?->slug,
        ], filled(...));

        ConfigureSubscriptionCheckout::apply($subscription, $account, $offer, $founderCouponId);

        $subscription->withMetadata($offerMetadata);

        $interval = filled($plan) ? Interval::forPrice($plan, $priceId) : Interval::Monthly;

        $session = $subscription->checkout([
            'success_url' => route('app.billing.processing', ['from' => $origin->value]).'&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $cancelUrl,
            'metadata' => array_filter([
                ConfigureSubscriptionCheckout::PLAN_METADATA_KEY => $plan?->slug->value,
                ConfigureSubscriptionCheckout::INTERVAL_METADATA_KEY => $interval->value,
                ConfigureSubscriptionCheckout::OFFER_SLUG_METADATA_KEY => $offer?->slug,
            ], filled(...)),
        ]);

        rescue(function () use ($account, $plan, $interval, $offer): void {
            CaptureAccountEvent::dispatchIf(
                PostHogService::isEnabled() && filled($account->owner_id),
                (string) $account->owner_id,
                (string) $account->id,
                CheckoutEvent::Started,
                [
                    'plan_name' => $plan?->name,
                    'interval' => $interval->value,
                    'offer' => $offer?->slug,
                ],
            );
        });

        return Inertia::location($session->url);
    }

    /**
     * A marketing offer applies to any launch plan's monthly price, never to a
     * yearly one. Yearly is excluded on purpose: a coupon built for a few
     * months (`duration_in_months`) would be applied to the whole annual
     * invoice, which is the same reason the Founder offer skips yearly.
     */
    private function qualifiesForOffer(?Plan $plan, string $priceId): bool
    {
        return $plan?->slug->isLaunchTier() === true
            && $plan->stripe_monthly_price_id === $priceId;
    }
}
