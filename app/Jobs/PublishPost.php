<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Post\FinalizePostPublication;
use App\Enums\Post\Status as PostStatus;
use App\Models\Post;
use App\Services\Social\TokenRedactor;
use App\Support\Billing\PublicationQuota;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublishPost implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public Post $post) {}

    public function handle(): void
    {
        $this->post->refresh();

        if (in_array($this->post->status, [
            PostStatus::Published,
            PostStatus::Failed,
        ], true)) {
            return;
        }

        $account = $this->post->workspace->account;

        if ($account->annualPayments()->exists() && ! $account->hasAppAccess()) {
            app(PublicationQuota::class)->releaseReserved($this->post);
            $this->post->update(['status' => PostStatus::Draft, 'scheduled_at' => null]);

            return;
        }

        $this->post->markAsPublishing();

        if (! $this->post->hasChannel()) {
            app(FinalizePostPublication::class)->handle($this->post);

            return;
        }

        PublishToSocialPlatform::dispatch($this->post);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('PublishPost job failed', [
            'post_id' => $this->post->id,
            'error' => TokenRedactor::redact($exception?->getMessage()),
        ]);

        // The publication itself may still be in flight (the channel job is
        // the one that owns its terminal state), so settle through the shared
        // finalizer instead of forcing the post to failed here.
        app(FinalizePostPublication::class)->handle($this->post);
    }
}
