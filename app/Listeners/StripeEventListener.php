<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Offer\RedeemOffer;
use App\Enums\Post\Status as PostStatus;
use App\Enums\PostHog\BillingEvent;
use App\Jobs\PostHog\TrackBilling;
use App\Jobs\PostHog\TrackCheckoutCompleted;
use App\Jobs\PostHog\TrackPlanChanged;
use App\Jobs\PostHog\TrackTrialConverted;
use App\Jobs\PostHog\TrackTrialStarted;
use App\Models\Account;
use App\Models\Plan;
use App\Models\Post;
use App\Services\PostHogService;
use App\Services\Social\TokenRedactor;
use App\Support\Billing\AnnualCheckout;
use App\Support\Billing\ConfigureSubscriptionCheckout;
use App\Support\Billing\PublicationQuota;
use App\Support\Billing\StripeValue;
use App\Support\Billing\SubscriptionPlanSync;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Events\WebhookHandled;
use Laravel\Cashier\Events\WebhookReceived;
use Stripe\Event as StripeEvent;
use Stripe\Subscription as StripeSubscription;
use Throwable;

class StripeEventListener
{
    public function handle(WebhookHandled|WebhookReceived $event): void
    {
        $type = data_get($event->payload, 'type');

        if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.async_payment_failed', 'checkout.session.expired'], true)
            && data_get($event->payload, 'data.object.metadata.annual_payment_id')) {
            app(AnnualCheckout::class)->fulfill(data_get($event->payload, 'data.object', []), $type);

            return;
        }

        if ($type === 'charge.refunded') {
            app(AnnualCheckout::class)->refund(data_get($event->payload, 'data.object', []));

            return;
        }

        $eventId = data_get($event->payload, 'id');

        try {
            if ($this->alreadyProcessed($eventId)) {
                return;
            }

            $type = data_get($event->payload, 'type');
            $stripeCustomerId = data_get($event->payload, 'data.object.customer');

            if (! $stripeCustomerId) {
                return;
            }

            /** @var Account|null $account */
            $account = Cashier::findBillable($stripeCustomerId);

            if (! $account) {
                return;
            }

            match ($type) {
                StripeEvent::TYPE_CUSTOMER_SUBSCRIPTION_CREATED => $this->handleSubscriptionCreated($account, $event->payload),
                StripeEvent::TYPE_CUSTOMER_SUBSCRIPTION_UPDATED => $this->handleSubscriptionUpdated($account, $event->payload),
                StripeEvent::TYPE_CUSTOMER_SUBSCRIPTION_DELETED => $this->handleSubscriptionDeleted($account, $event->payload),
                default => null,
            };
        } catch (Throwable $e) {
            if ($eventId) {
                Cache::forget("stripe_webhook_event:{$eventId}");
            }

            Log::error('Stripe webhook processing failed', [
                'event_id' => $eventId,
                'event_type' => data_get($event->payload, 'type'),
                'error' => TokenRedactor::redact($e->getMessage()),
            ]);

            throw $e;
        }
    }

    /**
     * A subscription is born either `trialing` (card-required trial, no charge
     * yet) or `active` (an offer without a trial, or no offer, charged at once): two
     * business events, see App\Support\StripeSubscriptionConversion.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handleSubscriptionCreated(Account $account, array $payload): void
    {
        $previousPlan = $account->plan?->name;
        $convertsTrialWithoutCard = $this->convertsTrialWithoutCard($account, $payload);

        if ($plan = $this->resolvePlanFromSubscriptionItems($payload, $account)) {
            $account->update([
                'plan_id' => $plan->id,
                'trial_ends_at' => null,
            ]);
        }

        $this->recordFirstPayment($account, $payload);
        $this->redeemOffer($account, $payload);

        TrackBilling::dispatchIf(PostHogService::shouldTrack(), (string) $account->id, BillingEvent::Created, $payload, $previousPlan);
        TrackTrialConverted::dispatchIf(PostHogService::shouldTrack() && $convertsTrialWithoutCard, (string) $account->id, $payload, withRevenue: false);
        TrackTrialStarted::dispatchIf(PostHogService::shouldTrack() && $this->currentStatus($payload) === StripeSubscription::STATUS_TRIALING, (string) $account->id, $payload);
        TrackCheckoutCompleted::dispatchIf(PostHogService::shouldTrack() && $this->currentStatus($payload) === StripeSubscription::STATUS_ACTIVE, (string) $account->id, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function handleSubscriptionUpdated(Account $account, array $payload): void
    {
        $previousPlan = $account->plan?->name;
        $convertsTrialWithoutCard = $this->convertsTrialWithoutCard($account, $payload);

        $this->syncPaymentGracePeriod($account, $payload);

        if ($plan = $this->resolvePlanFromSubscriptionItems($payload, $account)) {
            $attributes = ['plan_id' => $plan->id];

            if ($account->pending_plan_id === $plan->id) {
                $attributes += [
                    'pending_plan_id' => null,
                    'pending_plan_effective_at' => null,
                    'stripe_plan_schedule_id' => null,
                ];
            }

            $account->update($attributes);
        }

        $this->recordFirstPayment($account, $payload);
        $this->redeemOffer($account, $payload);

        $status = $this->currentStatus($payload);

        if ($status === 'canceled' || ($status === 'unpaid' && $account->requiresPaymentRecovery())) {
            $this->pauseFuturePosts($account);
        }

        TrackBilling::dispatchIf(PostHogService::shouldTrack(), (string) $account->id, BillingEvent::Updated, $payload, $previousPlan);
        TrackTrialConverted::dispatchIf(PostHogService::shouldTrack() && (($this->convertedFromTrial($payload) && $this->isNowActive($payload)) || $convertsTrialWithoutCard), (string) $account->id, $payload);
        TrackPlanChanged::dispatchIf(PostHogService::shouldTrack() && $this->priceChanged($payload), (string) $account->id, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function handleSubscriptionDeleted(Account $account, array $payload): void
    {
        if (blank($account->plan_id) && ! $account->hasPaidSubscription()) {
            return;
        }

        $previousPlan = $account->plan?->name;
        $account->update(['payment_grace_ends_at' => null]);
        $this->pauseFuturePosts($account);

        TrackBilling::dispatchIf(
            PostHogService::shouldTrack() && $this->claimCancellation($payload),
            (string) $account->id,
            BillingEvent::Cancelled,
            $payload,
            $previousPlan,
        );
    }

    /**
     * One subscription.cancelled per subscription. A dunning that ends in
     * `unpaid` clears plan_id before the delete arrives, so plan_id can no
     * longer tell a first delivery from one Stripe redelivers days later.
     *
     * @param  array<string, mixed>  $payload
     */
    private function claimCancellation(array $payload): bool
    {
        $subscriptionId = data_get($payload, 'data.object.id');

        return blank($subscriptionId) || Cache::add("posthog:subscription_cancelled:{$subscriptionId}", true, now()->addDays(30));
    }

    private function pauseFuturePosts(Account $account): void
    {
        Post::query()
            ->whereHas('workspace', fn ($query) => $query->where('account_id', $account->id))
            ->where('status', PostStatus::Scheduled)
            ->each(function (Post $post): void {
                app(PublicationQuota::class)->releaseReserved($post);
                $post->update([
                    'status' => PostStatus::Draft,
                    'scheduled_at' => null,
                ]);
            });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function syncPaymentGracePeriod(Account $account, array $payload): void
    {
        $status = $this->currentStatus($payload);

        if (in_array($status, ['past_due', 'unpaid'], true)) {
            if (! $account->payment_grace_ends_at) {
                $account->update([
                    'payment_grace_ends_at' => now()->addDays(
                        max(0, (int) config('trypost.billing.payment_grace_days', 3))
                    ),
                ]);
            }

            return;
        }

        if (in_array($status, ['active', 'trialing'], true) && $account->payment_grace_ends_at) {
            $account->update(['payment_grace_ends_at' => null]);
        }
    }

    /**
     * Claim the event before processing, so duplicate deliveries do not repeat
     * side effects. A failed claim is released and the exception is propagated
     * to Stripe for a retry instead of acknowledging an incomplete update.
     */
    private function alreadyProcessed(?string $eventId): bool
    {
        if (! $eventId) {
            return false;
        }

        return ! Cache::add("stripe_webhook_event:{$eventId}", true, now()->addDay());
    }

    /**
     * A subscription created during a trial without a card the account took
     * from an offer (`Account::subscribedDuringTrialWithoutCard()`) turns
     * active: on created, or when an incomplete one is paid. The conversion is
     * claimed atomically per subscription, so its created and updated webhooks
     * handled at the same time count it once.
     *
     * @param  array<string, mixed>  $payload
     */
    private function resolvePlanFromSubscriptionItems(array $payload, Account $account): ?Plan
    {
        $priceIds = collect(data_get($payload, 'data.object.items.data', []))
            ->pluck('price.id')
            ->filter()
            ->all();

        if (empty($priceIds)) {
            return null;
        }

        $plan = Plan::forStripePrices($priceIds)->first();

        if (! $plan) {
            Log::warning('Stripe webhook: no matching plan found in subscription items', [
                'account_id' => $account->id,
                'price_ids' => $priceIds,
            ]);
        }

        return $plan;
    }

    /**
     * The first time a subscription is active the account has been charged:
     * kept on the account because Cashier clears `trial_ends_at` on delete.
     *
     * @param  array<string, mixed>  $payload
     */
    private function recordFirstPayment(Account $account, array $payload): void
    {
        if (! $this->isNowActive($payload) || filled($account->first_paid_at)) {
            return;
        }

        Account::withoutTimestamps(fn (): bool => $account->forceFill(['first_paid_at' => now()])->saveQuietly());
    }

    /**
     * A subscription created during a trial without a card the account took
     * from an offer (`Account::subscribedDuringTrialWithoutCard()`) turns
     * active: on created, or when an incomplete one is paid. The conversion is
     * claimed atomically per subscription, so its created and updated webhooks
     * handled at the same time count it once.
     *
     * @param  array<string, mixed>  $payload
     */
    private function convertsTrialWithoutCard(Account $account, array $payload): bool
    {
        if (! $this->startsActive($payload)) {
            return false;
        }

        $subscriptionId = data_get($payload, 'data.object.id', $account->id);
        $subscribedAt = StripeValue::timestamp(data_get($payload, 'data.object.created')) ?? now();

        return $account->subscribedDuringTrialWithoutCard($subscribedAt)
            && Cache::add("posthog:trial_converted:{$subscriptionId}", true, now()->addDay());
    }

    /**
     * The subscription turns active now: created active, or paid after it was
     * created incomplete. A renewal or a plan change of an active one is not.
     *
     * @param  array<string, mixed>  $payload
     */
    private function startsActive(array $payload): bool
    {
        return $this->isNowActive($payload) && (
            data_get($payload, 'type') === StripeEvent::TYPE_CUSTOMER_SUBSCRIPTION_CREATED
            || data_get($payload, 'data.previous_attributes.status') === StripeSubscription::STATUS_INCOMPLETE
        );
    }

    /**
     * An offer is used once its subscription is active or trialing: an
     * incomplete one may never be paid, and would use up a place for nothing.
     *
     * @param  array<string, mixed>  $payload
     */
    private function redeemOffer(Account $account, array $payload): void
    {
        if (! SubscriptionPlanSync::allows($this->currentStatus($payload))) {
            return;
        }

        RedeemOffer::execute($account, data_get($payload, ['data', 'object', 'metadata', ConfigureSubscriptionCheckout::OFFER_METADATA_KEY]));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function currentStatus(array $payload): mixed
    {
        return data_get($payload, 'data.object.status');
    }

    /**
     * True for a transition originating from a trial: either the immediate
     * `trialing` -> `active` charge, or a `past_due` -> `active` recovery
     * after the trial's first charge attempt failed. `trial_end` is never
     * cleared by Stripe once set, so it can't by itself distinguish that
     * recovery from an unrelated `past_due` -> `active` recovery on a much
     * later billing cycle (e.g. a long-time paying customer's card getting
     * declined and then updated). The item's `current_period_start` is what
     * actually pins this to the trial's own first billing period — it only
     * equals `trial_end` for that first period, never for a later one.
     *
     * @param  array<string, mixed>  $payload
     */
    private function convertedFromTrial(array $payload): bool
    {
        $previousStatus = data_get($payload, 'data.previous_attributes.status');

        if ($previousStatus === StripeSubscription::STATUS_TRIALING) {
            return true;
        }

        if ($previousStatus !== StripeSubscription::STATUS_PAST_DUE) {
            return false;
        }

        $trialEnd = data_get($payload, 'data.object.trial_end');
        $currentPeriodStart = data_get($payload, 'data.object.items.data.0.current_period_start');

        return $trialEnd !== null && $currentPeriodStart === $trialEnd;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function priceChanged(array $payload): bool
    {
        $previousPriceId = data_get($payload, 'data.previous_attributes.items.data.0.price.id');

        return filled($previousPriceId) && $previousPriceId !== data_get($payload, 'data.object.items.data.0.price.id');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function isNowActive(array $payload): bool
    {
        return $this->currentStatus($payload) === StripeSubscription::STATUS_ACTIVE;
    }
}
