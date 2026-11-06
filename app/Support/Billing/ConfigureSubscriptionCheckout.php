<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Models\Account;
use App\Models\Offer;
use Laravel\Cashier\SubscriptionBuilder;
use RuntimeException;
use Stripe\Subscription as StripeSubscription;

/**
 * Applies the Checkout options two programs share one session for:
 *
 * - a marketing `Offer` (`?offer=` links, Facebook-style campaigns): its
 *   coupon, its trial and its promotion-code field, all configured on the row;
 *
 * An offer owns the whole decision when present, so its row stays the single
 * source of truth for that checkout; the env recipe only fills in the checks
 * without an offer. That includes the trial: an offer's `trial_days` replaces
 * the env trial length, so a 14-day campaign is not silently shortened to the
 * advertised `CASHIER_TRIAL_DAYS`. A recurring coupon (Founder) takes the
 * coupon slot and keeps the advertised first-checkout trial.
 */
final class ConfigureSubscriptionCheckout
{
    public const PLAN_METADATA_KEY = 'trypost_plan_slug';

    public const INTERVAL_METADATA_KEY = 'trypost_interval';

    public const OFFER_METADATA_KEY = 'trypost_offer_id';

    public const OFFER_SLUG_METADATA_KEY = 'trypost_offer_slug';

    /**
     * Stripe Checkout rejects subscription trials shorter than 48 hours.
     */
    public const MIN_CHECKOUT_TRIAL_DAYS = 2;

    /**
     * Checkout Sessions remain open for up to 24 hours. Cashier converts trial
     * days to an absolute timestamp when opening the session, so reserve one
     * day to guarantee the advertised trial after checkout is completed.
     */
    public const CHECKOUT_COMPLETION_BUFFER_DAYS = 1;

    /**
     * @param  string|null  $recurringCouponId  the Founder coupon reserved for the plan, if any
     *
     * @throws RuntimeException when a coupon would be applied while the promotion
     *                          code field is also enabled (Stripe rejects both)
     */
    public static function apply(
        SubscriptionBuilder $subscription,
        Account $account,
        ?Offer $offer = null,
        ?string $recurringCouponId = null,
    ): SubscriptionBuilder {
        $couponId = $recurringCouponId ?? $offer?->stripe_coupon_id;
        $couponKeepsTrial = true;

        if (blank($couponId) && self::shouldApplyFirstMonthCoupon($account)) {
            $couponId = (string) config('cashier.first_month_coupon_id');
            // A first-month coupon charges at once: it wins over the trial.
            $couponKeepsTrial = false;
        }

        if (filled($couponId)) {
            if (self::allowPromotionCodes($offer)) {
                throw new RuntimeException(
                    'Cannot apply a fixed Checkout coupon while the promotion code field is enabled: '
                    .'Stripe Checkout rejects discounts and allow_promotion_codes on the same session.'
                );
            }

            $subscription->withCoupon((string) $couponId);

            if ($couponKeepsTrial) {
                self::applyTrial($subscription, $account, $offer);
            }

            return $subscription;
        }

        self::applyTrial($subscription, $account, $offer);

        if (self::allowPromotionCodes($offer)) {
            $subscription->allowPromotionCodes();
        }

        return $subscription;
    }

    /**
     * An offer brings its own trial; without one the env recipe decides, so a
     * first-time subscriber still gets the advertised trial before the charge.
     */
    private static function applyTrial(SubscriptionBuilder $subscription, Account $account, ?Offer $offer): void
    {
        if (filled($offer)) {
            // The offer owns the trial length, but days never stack on a trial
            // the account already holds: Billing can subscribe mid-trial,
            // where Welcome never can.
            if ($offer->hasTrial() && ! $account->isOnTrial()) {
                $subscription->trialDays(max(self::MIN_CHECKOUT_TRIAL_DAYS, $offer->trial_days));
            }

            return;
        }

        if (! (bool) config('trypost.billing.require_card_for_trial', true)
            || ! self::isFirstTimeSubscriber($account)) {
            return;
        }

        $trialDays = (int) config('cashier.trial_days');

        if ($trialDays > 0) {
            $subscription->trialDays(max(
                self::MIN_CHECKOUT_TRIAL_DAYS,
                $trialDays + self::CHECKOUT_COMPLETION_BUFFER_DAYS,
            ));
        }
    }

    /**
     * The offer decides when present; without one the env knob does.
     */
    private static function allowPromotionCodes(?Offer $offer): bool
    {
        if (filled($offer)) {
            return (bool) $offer->allow_promotion_codes;
        }

        return (bool) config('cashier.allow_promotion_codes', false);
    }

    /**
     * Fixed amount_off first-month coupons only fit a new customer checking out a
     * single workspace. A subscription that never left incomplete never became
     * real, so a retry after a failed first attempt still qualifies; any started
     * subscription (even canceled) does not.
     */
    private static function shouldApplyFirstMonthCoupon(Account $account): bool
    {
        if (! (bool) config('trypost.billing.require_card_for_trial', true)) {
            return false;
        }

        $couponId = config('cashier.first_month_coupon_id');

        if (! is_string($couponId) || $couponId === '') {
            return false;
        }

        return $account->workspaces()->count() === 1
            && self::isFirstTimeSubscriber($account);
    }

    /**
     * True when the account has never had a real Stripe subscription. Rows that
     * stayed in incomplete / incomplete_expired never became billable, so a
     * retry after a failed first Checkout still counts as first-time.
     */
    private static function isFirstTimeSubscriber(Account $account): bool
    {
        return ! $account->subscriptions()
            ->whereNotIn('stripe_status', [
                StripeSubscription::STATUS_INCOMPLETE,
                StripeSubscription::STATUS_INCOMPLETE_EXPIRED,
            ])
            ->exists();
    }
}
