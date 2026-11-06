<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Account\LifecycleStage;
use App\Models\Traits\BillsOwnerAsStripeCustomer;
use App\Models\Traits\HasOnboarding;
use App\Models\Traits\HasUsage;
use App\Support\Billing\PlanEntitlements;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Stripe\Subscription as StripeSubscription;

class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use BillsOwnerAsStripeCustomer, HasFactory, HasOnboarding, HasUsage, HasUuids;

    public const SUBSCRIPTION_NAME = 'default';

    /**
     * Redis/cache key for aggregated post counts across the account's workspaces.
     * Invalidated by the PostHog usage sync job before re-reading aggregates for analytics.
     */
    public static function postsCountCacheKey(string $accountId): string
    {
        return "account:{$accountId}:posts_count";
    }

    protected $fillable = [
        'owner_id',
        'name',
        'onboarding_completed_at',
        'billing_tax_id',
        'billing_zipcode',
        'billing_street',
        'billing_number',
        'billing_complement',
        'billing_neighborhood',
        'billing_city',
        'billing_state',
        'plan_id',
        'pending_plan_id',
        'pending_plan_effective_at',
        'stripe_plan_schedule_id',
        'trial_ends_at',
        'payment_grace_ends_at',
    ];

    protected $casts = [
        'billing_tax_id' => 'encrypted',
        'trial_ends_at' => 'datetime',
        'payment_grace_ends_at' => 'datetime',
        'pending_plan_effective_at' => 'datetime',
        'onboarding_completed_at' => 'datetime',
        'onboarding_dismissed_at' => 'datetime',
        'onboarding_skipped_steps' => 'array',
        'lifecycle_stage' => LifecycleStage::class,
        'lifecycle_stage_changed_at' => 'datetime',
        'activated_at' => 'datetime',
        'first_paid_at' => 'datetime',
    ];

    protected $hidden = ['billing_tax_id'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function pendingPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'pending_plan_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function workspaces(): HasMany
    {
        return $this->hasMany(Workspace::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(Invite::class);
    }
    public function annualPayments(): HasMany
    {
        return $this->hasMany(AnnualPayment::class);
    }

    public function activeAnnualPayment(): ?AnnualPayment
    {
        return $this->annualPayments()->where('status', 'paid')
            ->where('access_ends_at', '>', now())->latest('paid_at')->first();
    }

    public function publicationQuotaEntries(): HasMany
    {
        return $this->hasMany(PublicationQuotaEntry::class);
    }

    public function hasActiveSubscription(): bool
    {
        if (config('trypost.self_hosted')) {
            return true;
        }

        return $this->subscribed(self::SUBSCRIPTION_NAME) || $this->activeAnnualPayment() !== null;
    }

    /**
     * Whether the account may use the app (active subscription, or a generic
     * trial when REQUIRE_CARD_FOR_TRIAL is disabled).
     */
    public function hasAppAccess(): bool
    {
        if (config('trypost.self_hosted')) {
            return true;
        }

        if ($this->activeAnnualPayment()) {
            return true;
        }

        if ($this->hasPaymentIssue()) {
            return $this->isOnPaymentGracePeriod();
        }

        // A generic trial only exists when the visitor did not go through a
        // card-required Checkout: signup creates one only in no-card mode, and
        // an offer marked `requires_card = false` grants one by design. So the
        // trial itself is the access grant.
        return $this->subscribed(self::SUBSCRIPTION_NAME)
            || $this->onGenericTrial();
    }

    public function hasPaymentIssue(): bool
    {
        if (config('trypost.self_hosted')) {
            return false;
        }

        return in_array($this->subscription(self::SUBSCRIPTION_NAME)?->stripe_status, [
            StripeSubscription::STATUS_PAST_DUE,
            StripeSubscription::STATUS_UNPAID,
        ], true);
    }

    public function paymentGraceEndsAt(): ?CarbonInterface
    {
        if (! $this->hasPaymentIssue()) {
            return null;
        }

        if ($this->payment_grace_ends_at) {
            return $this->payment_grace_ends_at;
        }

        $subscriptionUpdatedAt = $this->subscription(self::SUBSCRIPTION_NAME)?->updated_at;

        return $subscriptionUpdatedAt?->copy()->addDays(
            max(0, (int) config('trypost.billing.payment_grace_days', 3))
        );
    }

    public function isOnPaymentGracePeriod(): bool
    {
        return $this->paymentGraceEndsAt()?->isFuture() ?? false;
    }

    public function requiresPaymentRecovery(): bool
    {
        return $this->hasPaymentIssue() && ! $this->isOnPaymentGracePeriod();
    }

    /**
     * Kept as a compatibility hook for workspace actions. Launch tiers bill
     * once per account, so workspace changes must never mutate Stripe quantity.
     */
    public function syncWorkspaceQuantity(): void
    {
        // Intentionally empty: one account always equals one subscription unit.
    }

    public function workspaceLimit(): ?int
    {
        if (config('trypost.self_hosted')) {
            return null;
        }

        return PlanEntitlements::effectivePlan($this)->workspace_limit;
    }

    public function canCreateWorkspace(): bool
    {
        return PlanEntitlements::canCreateWorkspace($this);
    }

    public function isPastDue(): bool
    {
        if (config('trypost.self_hosted')) {
            return false;
        }

        return (bool) $this->subscription(self::SUBSCRIPTION_NAME)?->pastDue();
    }

    public function isOnTrial(): bool
    {
        return $this->onGenericTrial() || (bool) $this->subscription(self::SUBSCRIPTION_NAME)?->onTrial();
    }

    public function activeTrialEndsAt(): ?CarbonInterface
    {
        $subscription = $this->subscription(self::SUBSCRIPTION_NAME);

        if ($subscription?->onTrial()) {
            return $subscription->trial_ends_at;
        }

        return $this->onGenericTrial() ? $this->trial_ends_at : null;
    }

    public function hasCompleteBillingAddress(): bool
    {
        return $this->billing_tax_id !== null
            && $this->billing_zipcode !== null
            && $this->billing_street !== null
            && $this->billing_number !== null
            && $this->billing_city !== null
            && $this->billing_state !== null
            && $this->billing_neighborhood !== null;
    }

    /**
     * Returns the displayable card for the billing UI. Falls back to the first
     * attached payment method when the customer has no
     * `invoice_settings.default_payment_method` (Stripe Checkout trials anchor
     * the card to the subscription, not the customer).
     *
     * @return array{brand: string, last4: string, exp_month: int, exp_year: int}|null
     */
    public function displayablePaymentMethod(): ?array
    {
        $paymentMethod = $this->defaultPaymentMethod() ?? $this->paymentMethods()->first();
        $card = $paymentMethod?->card;

        if (! $card) {
            return null;
        }

        return [
            'brand' => $card->brand,
            'last4' => $card->last4,
            'exp_month' => $card->exp_month,
            'exp_year' => $card->exp_year,
        ];
    }

    /** @return array<string, string> */
    public function billingAddressPayload(): array
    {
        return [
            'tax_id' => (string) $this->billing_tax_id,
            'zipcode' => (string) $this->billing_zipcode,
            'street' => (string) $this->billing_street,
            'number' => (string) $this->billing_number,
            'complement' => (string) ($this->billing_complement ?? ''),
            'neighborhood' => (string) $this->billing_neighborhood,
            'city' => (string) $this->billing_city,
            'state' => (string) $this->billing_state,
        ];
    }

    public function offers(): BelongsToMany
    {
        return $this->belongsToMany(Offer::class)->withPivot('claimed_at', 'redeemed_at');
    }

    /**
     * The offers this account used: a checkout with them became active or
     * trialing, or their trial without a card started.
     */
    public function redeemedOffers(): BelongsToMany
    {
        return $this->offers()->wherePivotNotNull('redeemed_at');
    }

    /**
     * The offer a checkout uses: the most recently claimed one the account may
     * still use. Without one it pays the full price.
     *
     * The offer's own `trial_days` wins over the env trial recipe at Checkout
     * (see ConfigureSubscriptionCheckout). A trial offer is skipped only while
     * the account is already on a trial, so its days never stack on the trial
     * the account already holds — which is the only reason Billing used to
     * drop every trial offer.
     */
    public function currentOffer(): ?Offer
    {
        return $this->offers()
            ->availableTo($this)
            ->when($this->isOnTrial(), fn (Builder $query): Builder => $query->withoutTrial())
            ->orderByPivot('claimed_at', 'desc')
            ->first();
    }

    public function posts(): HasManyThrough
    {
        return $this->hasManyThrough(Post::class, Workspace::class);
    }

    public function socialAccounts(): HasManyThrough
    {
        return $this->hasManyThrough(SocialAccount::class, Workspace::class);
    }

    /**
     * The aggregates the lifecycle stage is resolved from: whether any channel
     * exists, whatever its status, and the first and last posts TryPost published.
     */
    public function scopeWithLifecycleActivity(Builder $query): Builder
    {
        $publishedByTryPost = fn (Builder $posts): Builder => $posts->createdInTryPost()->publicationPublished();

        return $query
            ->withExists('socialAccounts as has_social_account')
            ->withMin(['posts as first_published_at' => $publishedByTryPost], 'published_at')
            ->withMax(['posts as last_published_at' => $publishedByTryPost], 'published_at')
            ->withCasts([
                'has_social_account' => 'boolean',
                'first_published_at' => 'datetime',
                'last_published_at' => 'datetime',
            ]);
    }

    /**
     * A subscription created at that moment falls inside a trial without a
     * card the account redeemed from an offer, whenever its webhook arrives.
     */
    public function subscribedDuringTrialWithoutCard(CarbonInterface $subscribedAt): bool
    {
        return $this->redeemedOffers()
            ->where('offers.requires_card', false)
            ->get()
            ->contains(fn (Offer $offer): bool => $subscribedAt->lessThan(Carbon::parse($offer->pivot->redeemed_at)->addDays($offer->trial_days)));
    }

    /**
     * Never billed and never redeemed an offer: a no-card trial is a redeemed
     * offer, so it counts as the first subscription and trials do not stack.
     * Cashier clears `trial_ends_at` on any new subscription, so the
     * redemption is the record that lasts.
     */
    public function isFirstTimeSubscriber(): bool
    {
        return ! $this->hasHadBillableSubscription() && $this->redeemedOffers()->doesntExist();
    }

    public function hasHadBillableSubscription(): bool
    {
        return $this->subscriptions->contains(fn (Subscription $subscription): bool => $subscription->becameBillable());
    }

    /**
     * Charged at least once. Cashier clears `trial_ends_at` when a subscription
     * is deleted, so a trial cancelled before its first charge cannot be told
     * apart from a paid one afterwards; `first_paid_at` keeps that fact.
     */
    public function hasPaidSubscription(): bool
    {
        return filled($this->first_paid_at);
    }

    public function subscriptionStatus(): string
    {
        $subscription = $this->subscription(self::SUBSCRIPTION_NAME);

        if (! $subscription) {
            return 'none';
        }

        return $subscription->canceled() ? 'canceled' : $subscription->stripe_status;
    }

    /**
     * The plan holds the price of the current subscription: what a billing
     * checkout waits for, so Processing never returns to billing on the
     * plan the account had before.
     */
    public function planMatchesSubscription(): bool
    {
        $subscription = $this->validSubscription();

        return filled($subscription)
            && Plan::forStripePrices([$subscription->stripe_price])->whereKey($this->plan_id)->exists();
    }

    /**
     * The subscription while it still gives access (what `subscribed()`
     * checks): active, trialing or in its grace period.
     */
    public function validSubscription(): ?Subscription
    {
        $subscription = $this->subscription(self::SUBSCRIPTION_NAME);

        return $subscription?->valid() ? $subscription : null;
    }
}
