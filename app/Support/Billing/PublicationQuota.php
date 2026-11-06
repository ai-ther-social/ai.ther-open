<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Enums\Billing\QuotaKind;
use App\Enums\Billing\QuotaStatus;
use App\Enums\Post\PublishStatus;
use App\Models\Account;
use App\Models\Post;
use App\Models\PublicationQuotaEntry;
use App\Support\BillingCycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The fork's publication ledger, on the upstream's one-post-one-destination
 * model. A post is its own destination, so an entry is keyed by the post and
 * the kind of credit it reserved: `content` for writing a post, `publication`
 * for delivering it to a network that bills per post (X).
 */
final class PublicationQuota
{
    public const string CONTENT_KEY = 'content';

    public const string PUBLICATION_KEY = 'publication';

    public function __construct(private readonly PublicationCreditCost $creditCost) {}

    /**
     * @return array{contentUsed: int, publicationCreditsUsed: int}
     */
    public function usage(Account $account): array
    {
        $cycleStartedAt = BillingCycle::for($account)->periodStart();
        $counts = PublicationQuotaEntry::query()
            ->where('account_id', $account->id)
            ->where('cycle_started_at', $cycleStartedAt)
            ->whereIn('status', $this->activeStatuses())
            ->selectRaw('kind, SUM(cost) AS aggregate')
            ->groupBy('kind')
            ->get()
            ->mapWithKeys(fn (PublicationQuotaEntry $entry): array => [
                $entry->kind->value => (int) $entry->getAttribute('aggregate'),
            ]);

        return [
            'contentUsed' => (int) $counts->get(QuotaKind::Content->value, 0),
            'publicationCreditsUsed' => (int) $counts->get(QuotaKind::PublicationCredit->value, 0),
        ];
    }

    public function reserve(Post $post): void
    {
        if (config('trypost.self_hosted')) {
            return;
        }

        DB::transaction(function () use ($post): void {
            $lockedPost = Post::query()->whereKey($post->id)->lockForUpdate()->firstOrFail();
            $account = $this->lockAccount($lockedPost);

            if (! $account->hasAppAccess()) {
                throw ValidationException::withMessages([
                    'status' => __('billing.flash.subscription_required'),
                ]);
            }

            $this->reserveKind(
                $account,
                $lockedPost,
                QuotaKind::Content,
                (int) $account->plan?->monthly_content_limit,
                __('posts.errors.content_quota_exhausted'),
                1,
                self::CONTENT_KEY,
            );

            $cost = $this->creditCost->forPost($lockedPost);

            if ($cost > 0) {
                $this->reserveKind(
                    $account,
                    $lockedPost,
                    QuotaKind::PublicationCredit,
                    (int) $account->plan?->monthly_publication_credits_limit,
                    __('posts.errors.publication_credit_quota_exhausted'),
                    $cost,
                    self::PUBLICATION_KEY,
                );

                return;
            }

            $this->releaseKind($lockedPost, QuotaKind::PublicationCredit);
        });
    }

    public function releaseReserved(Post $post): void
    {
        if (config('trypost.self_hosted')) {
            return;
        }

        PublicationQuotaEntry::query()
            ->where('post_id', $post->id)
            ->where('status', QuotaStatus::Reserved)
            ->update([
                'status' => QuotaStatus::Released,
                'released_at' => now(),
            ]);
    }

    public function capture(Post $post): void
    {
        if (config('trypost.self_hosted')) {
            return;
        }

        DB::transaction(function () use ($post): void {
            $this->captureKind($post, QuotaKind::Content);

            if ($this->creditCost->forPost($post) > 0) {
                $this->captureKind($post, QuotaKind::PublicationCredit, self::PUBLICATION_KEY);
            }
        });
    }

    public function markPendingConfirmation(Post $post): void
    {
        if (config('trypost.self_hosted')) {
            return;
        }

        PublicationQuotaEntry::query()
            ->where('post_id', $post->id)
            ->whereIn('quota_key', [self::CONTENT_KEY, self::PUBLICATION_KEY])
            ->where('status', QuotaStatus::Reserved)
            ->update(['status' => QuotaStatus::PendingConfirmation]);
    }

    public function hasPendingConfirmation(Post $post): bool
    {
        if (config('trypost.self_hosted')) {
            return false;
        }

        return PublicationQuotaEntry::query()
            ->where('post_id', $post->id)
            ->where('status', QuotaStatus::PendingConfirmation)
            ->exists();
    }

    /**
     * Reopen ambiguous reservations only after an operator has verified that
     * the remote platform did not create a post. The next attempt reuses the
     * same quota cycle instead of consuming a second unit.
     */
    public function reconcileAsNotPublished(Post $post): void
    {
        if (config('trypost.self_hosted')) {
            return;
        }

        PublicationQuotaEntry::query()
            ->where('post_id', $post->id)
            ->where('status', QuotaStatus::PendingConfirmation)
            ->update([
                'status' => QuotaStatus::Reserved,
                'captured_at' => null,
                'released_at' => null,
            ]);
    }

    public function finalize(Post $post): void
    {
        if (config('trypost.self_hosted')) {
            return;
        }

        DB::transaction(function () use ($post): void {
            $published = in_array($post->publish_status, [PublishStatus::Published, PublishStatus::PendingReview], true);

            if ($published) {
                $this->captureKind($post, QuotaKind::Content);
                $this->captureKind($post, QuotaKind::PublicationCredit);

                return;
            }

            // The post did not go out: the credits go back to the account so
            // the user can try again without spending twice. Only plain
            // reservations are cleared — `PendingConfirmation` marks an
            // ambiguous remote result that must stay counted until an operator
            // reconciles it; releasing it here would let the same credit be
            // spent twice or a duplicate post slip through.
            $this->releaseKind($post, QuotaKind::Content);
            $this->releaseKind($post, QuotaKind::PublicationCredit);
        });
    }

    private function lockAccount(Post $post): Account
    {
        $accountId = $post->workspace()->value('account_id');

        return Account::query()
            ->with('plan')
            ->whereKey($accountId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function reserveKind(
        Account $account,
        Post $post,
        QuotaKind $kind,
        int $limit,
        string $message,
        int $cost,
        string $quotaKey,
    ): void {
        // One post is one destination, so there is at most one entry of a kind
        // per post and cycle — including the rows a split post inherited from
        // the multi-destination days, whatever `quota_key` they carry.
        $existing = PublicationQuotaEntry::query()
            ->where('post_id', $post->id)
            ->where('kind', $kind)
            ->whereIn('status', $this->activeStatuses())
            ->lockForUpdate()
            ->first();

        $cycle = BillingCycle::for($account);
        $used = PublicationQuotaEntry::query()
            ->where('account_id', $account->id)
            ->where('kind', $kind)
            ->where('cycle_started_at', $cycle->periodStart())
            ->whereIn('status', $this->activeStatuses())
            ->sum('cost');

        $usedWithoutExisting = $used - (int) ($existing?->cost ?? 0);

        if ($limit <= 0 || $usedWithoutExisting + $cost > $limit) {
            throw ValidationException::withMessages(['status' => $message]);
        }

        $attributes = [
            'account_id' => $account->id,
            'kind' => $kind,
            'platform' => $post->platform,
            'quota_key' => $quotaKey,
            'cost' => $cost,
            'status' => QuotaStatus::Reserved,
            'reserved_at' => now(),
            'captured_at' => null,
            'released_at' => null,
        ];

        if ($existing) {
            $existing->update($attributes);

            return;
        }

        PublicationQuotaEntry::query()->updateOrCreate(
            [
                'post_id' => $post->id,
                'quota_key' => $quotaKey,
                'cycle_started_at' => $cycle->periodStart(),
            ],
            $attributes,
        );
    }

    private function captureKind(Post $post, QuotaKind $kind, ?string $quotaKey = null): void
    {
        PublicationQuotaEntry::query()
            ->where('post_id', $post->id)
            ->whereIn('status', [QuotaStatus::Reserved, QuotaStatus::PendingConfirmation])
            ->where('kind', $kind)
            ->when($quotaKey, fn ($query) => $query->where('quota_key', $quotaKey))
            ->update([
                'status' => QuotaStatus::Captured,
                'captured_at' => now(),
                'released_at' => null,
            ]);
    }

    private function releaseKind(Post $post, QuotaKind $kind): void
    {
        PublicationQuotaEntry::query()
            ->where('post_id', $post->id)
            ->where('kind', $kind)
            ->where('status', QuotaStatus::Reserved)
            ->update([
                'status' => QuotaStatus::Released,
                'released_at' => now(),
            ]);
    }

    /**
     * @return array<int, QuotaStatus>
     */
    private function activeStatuses(): array
    {
        return [
            QuotaStatus::Reserved,
            QuotaStatus::Captured,
            QuotaStatus::PendingConfirmation,
        ];
    }
}
