<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Models\Account;
use App\Models\Offer;
use App\Models\Subscription;
use App\Support\Mcp\SupportActionLinks;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly(true)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
#[Description('Inspect billing, plan tier, Stripe customer ID, Cashier subscriptions (status, trial, grace period, cancellation), app access flags, and claimed or redeemed promotional offers for an account.')]
class InspectBillingTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'account_id' => ['required', 'uuid'],
        ]);

        $account = Account::query()
            ->with(['owner', 'plan', 'subscriptions', 'offers', 'redeemedOffers'])
            ->find($validated['account_id']);

        if (! $account instanceof Account) {
            return Response::error('Account not found.');
        }

        $currentOffer = $account->currentOffer();

        return Response::structured([
            'account_id' => $account->id,
            'account_name' => $account->name,
            'owner_email' => $account->owner?->email,
            'plan' => $account->plan ? [
                'id' => $account->plan->id,
                'slug' => $account->plan->slug->value,
                'name' => $account->plan->name,
                'monthly_price_cents' => $account->plan->monthly_price_cents,
                'annual_price_cents' => $account->plan->annual_price_cents,
                'workspace_limit' => $account->plan->workspace_limit,
                'allows_api_keys' => $account->plan->allowsApiKeys(),
                'allows_webhooks' => $account->plan->allowsWebhooks(),
            ] : null,
            'stripe_id' => $account->stripe_id,
            'payment_method' => [
                'type' => $account->pm_type,
                'last_four' => $account->pm_last_four,
            ],
            'has_app_access' => $account->hasAppAccess(),
            'has_active_subscription' => $account->hasActiveSubscription(),
            'subscription_status' => $account->subscriptionStatus(),
            'plan_matches_subscription' => $account->planMatchesSubscription(),
            'is_past_due' => $account->isPastDue(),
            'is_on_trial' => $account->isOnTrial(),
            'active_trial_ends_at' => $account->activeTrialEndsAt()?->toIso8601String(),
            'generic_trial_ends_at' => $account->trial_ends_at?->toIso8601String(),
            'has_paid_subscription' => $account->hasPaidSubscription(),
            'is_first_time_subscriber' => $account->isFirstTimeSubscriber(),
            'first_paid_at' => $account->first_paid_at?->toIso8601String(),
            'subscriptions' => $account->subscriptions->map(fn (Subscription $subscription): array => [
                'id' => $subscription->id,
                'type' => $subscription->type,
                'stripe_id' => $subscription->stripe_id,
                'stripe_status' => $subscription->stripe_status,
                'stripe_price' => $subscription->stripe_price,
                'quantity' => $subscription->quantity,
                'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
                'on_grace_period' => $subscription->onGracePeriod(),
                'on_trial' => $subscription->onTrial(),
                'canceled' => $subscription->canceled(),
                'past_due' => $subscription->pastDue(),
                'active' => $subscription->active(),
                'created_at' => $subscription->created_at?->toIso8601String(),
            ])->values()->all(),
            'offers' => [
                'current_offer' => $currentOffer ? $this->formatOffer($currentOffer) : null,
                'redeemed' => $account->redeemedOffers
                    ->map(fn (Offer $offer): array => $this->formatOffer($offer))
                    ->values()
                    ->all(),
                'claimed' => $account->offers
                    ->map(fn (Offer $offer): array => $this->formatOffer($offer))
                    ->values()
                    ->all(),
            ],
            'action_links' => SupportActionLinks::forTopic('billing'),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Account UUID to inspect billing for.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOffer(Offer $offer): array
    {
        $claimedAt = $offer->pivot?->claimed_at;
        $redeemedAt = $offer->pivot?->redeemed_at;

        return [
            'id' => $offer->id,
            'slug' => $offer->slug,
            'stripe_coupon_id' => $offer->stripe_coupon_id,
            'trial_days' => $offer->trial_days,
            'requires_card' => $offer->requires_card,
            'allow_promotion_codes' => $offer->allow_promotion_codes,
            'first_subscription_only' => $offer->first_subscription_only,
            'starts_at' => $offer->starts_at?->toIso8601String(),
            'ends_at' => $offer->ends_at?->toIso8601String(),
            'claimed_at' => $claimedAt ? Carbon::parse($claimedAt)->toIso8601String() : null,
            'redeemed_at' => $redeemedAt ? Carbon::parse($redeemedAt)->toIso8601String() : null,
        ];
    }
}
