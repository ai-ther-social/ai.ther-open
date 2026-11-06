<?php

declare(strict_types=1);

use App\Enums\Billing\QuotaKind;
use App\Enums\Billing\QuotaStatus;
use App\Enums\Plan\Slug;
use App\Enums\SocialAccount\Platform;
use App\Models\Account;
use App\Models\Plan;
use App\Models\Post;
use App\Models\PublicationQuotaEntry;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Billing\PublicationQuota;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    config()->set('trypost.self_hosted', false);

    $this->plan = Plan::query()->where('slug', Slug::Anjo)->firstOrFail();
    $this->plan->update([
        'monthly_content_limit' => 1,
        'monthly_publication_credits_limit' => 15,
    ]);
    $this->account = Account::factory()->create(['plan_id' => $this->plan->id]);
    subscribeAccount($this->account);
    $this->user = User::factory()->create(['account_id' => $this->account->id]);
    $this->workspace = Workspace::factory()->create([
        'account_id' => $this->account->id,
        'user_id' => $this->user->id,
    ]);
    $this->socialAccount = SocialAccount::factory()->linkedin()->create([
        'workspace_id' => $this->workspace->id,
    ]);
    $this->post = Post::factory()->forAccount($this->socialAccount)->create([
        'workspace_id' => $this->workspace->id,
        'user_id' => $this->user->id,
    ]);
});

/**
 * A post on a channel of the given platform: every post is one destination.
 */
function quotaPost(Platform|SocialAccount $platform, ?string $content = null): Post
{
    $account = $platform instanceof SocialAccount
        ? $platform
        : SocialAccount::factory()->create([
            'workspace_id' => test()->workspace->id,
            'platform' => $platform,
        ]);

    return Post::factory()->forAccount($account)->create([
        'workspace_id' => test()->workspace->id,
        'user_id' => test()->user->id,
        ...($content !== null ? ['content' => $content] : []),
    ]);
}

test('reserves one content unit idempotently per post and billing cycle', function () {
    $quota = app(PublicationQuota::class);

    $quota->reserve($this->post);
    $quota->reserve($this->post);

    expect(PublicationQuotaEntry::query()->count())->toBe(1);

    $entry = PublicationQuotaEntry::query()->firstOrFail();

    expect($entry->kind)->toBe(QuotaKind::Content)
        ->and($entry->status)->toBe(QuotaStatus::Reserved)
        ->and($entry->post_id)->toBe($this->post->id);
});

test('blocks a second post when the shared content allowance is exhausted', function () {
    app(PublicationQuota::class)->reserve($this->post);

    $secondPost = quotaPost($this->socialAccount);

    expect(fn () => app(PublicationQuota::class)->reserve($secondPost))
        ->toThrow(ValidationException::class);
});

test('reserves and captures publication credits for a chargeable platform', function () {
    $xPost = quotaPost(Platform::X);

    $quota = app(PublicationQuota::class);
    $quota->reserve($xPost);
    $quota->capture($xPost);

    expect(PublicationQuotaEntry::query()->where('kind', QuotaKind::Content)->firstOrFail()->status)
        ->toBe(QuotaStatus::Captured)
        ->and(PublicationQuotaEntry::query()->where('kind', QuotaKind::PublicationCredit)->firstOrFail()->status)
        ->toBe(QuotaStatus::Captured)
        ->and(PublicationQuotaEntry::query()->where('kind', QuotaKind::PublicationCredit)->firstOrFail()->cost)
        ->toBe(1);
});

test('reports only active content and publication credit usage for the current cycle', function () {
    $xPost = quotaPost(Platform::X);

    $quota = app(PublicationQuota::class);
    $quota->reserve($xPost);

    expect($quota->usage($this->account))->toBe([
        'contentUsed' => 1,
        'publicationCreditsUsed' => 1,
    ]);

    $quota->releaseReserved($xPost);

    expect($quota->usage($this->account))->toBe([
        'contentUsed' => 0,
        'publicationCreditsUsed' => 0,
    ]);
});

test('charges fifteen publication credits for an X post containing a link', function () {
    $xPost = quotaPost(Platform::X, '<p>Read more at https://example.com/news</p>');

    app(PublicationQuota::class)->reserve($xPost);

    expect(PublicationQuotaEntry::query()->where('kind', QuotaKind::PublicationCredit)->sole()->cost)
        ->toBe(15)
        ->and(app(PublicationQuota::class)->usage($this->account)['publicationCreditsUsed'])
        ->toBe(15);
});

test('updates an existing reservation when the platform cost changes', function () {
    $this->plan->update(['monthly_publication_credits_limit' => 20]);
    $xPost = quotaPost(Platform::X);

    $quota = app(PublicationQuota::class);
    $quota->reserve($xPost);
    $xPost->update(['content' => 'Read example.com/news']);
    $quota->reserve($xPost->fresh());

    expect(PublicationQuotaEntry::query()->where('kind', QuotaKind::PublicationCredit)->count())
        ->toBe(1)
        ->and(PublicationQuotaEntry::query()->where('kind', QuotaKind::PublicationCredit)->sole()->cost)
        ->toBe(15);
});

test('does not charge publication credits for platforms without a configured cost', function () {
    app(PublicationQuota::class)->reserve($this->post);

    expect(PublicationQuotaEntry::query()->where('kind', QuotaKind::PublicationCredit)->doesntExist())
        ->toBeTrue();
});

test('blocks a reservation when its weighted credit cost exceeds the remaining allowance', function () {
    $this->plan->update([
        'monthly_content_limit' => 2,
        'monthly_publication_credits_limit' => 15,
    ]);

    $firstLinked = quotaPost(Platform::X);
    app(PublicationQuota::class)->reserve($firstLinked);

    $linkedPost = quotaPost(Platform::X, 'https://example.com/offer');

    expect(fn () => app(PublicationQuota::class)->reserve($linkedPost))
        ->toThrow(ValidationException::class);
});

test('releases an unused reservation and allows it to be reserved again', function () {
    $quota = app(PublicationQuota::class);
    $quota->reserve($this->post);
    $quota->releaseReserved($this->post);

    expect(PublicationQuotaEntry::query()->firstOrFail()->status)->toBe(QuotaStatus::Released);

    $quota->reserve($this->post);

    expect(PublicationQuotaEntry::query()->firstOrFail()->status)->toBe(QuotaStatus::Reserved)
        ->and(PublicationQuotaEntry::query()->count())->toBe(1);
});

test('keeps ambiguous remote results reserved for reconciliation', function () {
    $quota = app(PublicationQuota::class);
    $quota->reserve($this->post);
    $quota->markPendingConfirmation($this->post);
    $this->post->markAsFailed('Unknown remote result');
    $quota->finalize($this->post);

    expect(PublicationQuotaEntry::query()->firstOrFail()->status)
        ->toBe(QuotaStatus::PendingConfirmation);
});

test('releases the reservations of a post that did not publish', function () {
    $quota = app(PublicationQuota::class);
    $quota->reserve($this->post);
    $this->post->markPublicationFailed('network refused');
    $quota->finalize($this->post);

    expect(PublicationQuotaEntry::query()->whereIn('kind', [QuotaKind::Content, QuotaKind::PublicationCredit])
        ->pluck('status')->unique()->all())
        ->toBe([QuotaStatus::Released]);
});

test('captures the reservations of a post the network published', function () {
    $quota = app(PublicationQuota::class);
    $quota->reserve($this->post);
    $this->post->markPublicationPublished('remote-1');
    $quota->finalize($this->post);

    expect(PublicationQuotaEntry::query()->where('kind', QuotaKind::Content)->sole()->status)
        ->toBe(QuotaStatus::Captured);
});

test('self hosted installations bypass commercial quotas', function () {
    config()->set('trypost.self_hosted', true);

    app(PublicationQuota::class)->reserve($this->post);

    expect(PublicationQuotaEntry::query()->count())->toBe(0);
});
