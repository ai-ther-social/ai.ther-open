<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Mail\RecipientTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class PostAtRisk extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Rehydrated, grouped-by-account rows — computed once (lazily, at send
     * time, never on the queue payload).
     */
    private ?Collection $atRiskGroups = null;

    public ?User $recipient = null;

    /**
     * Only the workspace and the recipient (real Eloquent models, reduced to
     * lightweight identifiers by SerializesModels), the post IDs, and the count
     * observed at dispatch time are carried on the queue payload. The rows
     * themselves are rehydrated in atRiskGroups() so the queued job's
     * serialized size stays small and the account/post details reflect
     * state as of send time, not as of dispatch time.
     *
     * $count drives the subject and preview text and is the dispatch-time
     * value, not re-derived from the rehydrated rows. If a row disappears
     * between dispatch and send, the subject may differ from the number of
     * rows actually listed in the body — an acceptable rare edge case.
     *
     * @param  array<int, string>  $postIds
     */
    public function __construct(
        public Workspace $workspace,
        public array $postIds,
        public int $count,
        ?User $recipient = null,
    ) {
        $this->recipient = $recipient;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectFor($this->count),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.post-at-risk',
            with: [
                'title' => __('mail.post_at_risk.title', [], $this->locale),
                'previewText' => $this->subjectFor($this->count),
                'intro' => __('mail.post_at_risk.intro', ['workspace' => $this->workspace->name], $this->locale),
                'reconnectCta' => __('mail.post_at_risk.reconnect_cta', [], $this->locale),
                'buttonText' => __('mail.post_at_risk.button', [], $this->locale),
                'locale' => $this->locale,
                'workspace' => $this->workspace,
                'atRiskGroups' => $this->atRiskGroups(),
                'url' => route('app.workspace.channels'),
            ],
        );
    }

    /**
     * @return Collection<int, array{account: mixed, posts: Collection<int, Post>, postsLabel: string}>
     */
    private function atRiskGroups(): Collection
    {
        if ($this->atRiskGroups !== null) {
            return $this->atRiskGroups;
        }

        $posts = Post::query()
            ->with('socialAccount')
            ->whereIn('id', $this->postIds)
            ->get();

        return $this->atRiskGroups = $posts->groupBy('social_account_id')
            // The account can be null if it was hard-deleted between dispatch
            // and send — nothing meaningful to render for it (no platform, no
            // handle), so it's dropped rather than crashing the render.
            ->filter(fn (Collection $group) => $group->first()->socialAccount !== null)
            ->map(function (Collection $group) {
                $postCount = $group->count();
                $recipient = $this->recipient ?? $this->workspace->owner;
                $times = $group->sortBy(fn (Post $post) => $post->scheduled_at)
                    ->map(fn (Post $post) => RecipientTime::clock($post->scheduled_at, $recipient))
                    ->implode(', ');

                return [
                    'account' => $group->first()->socialAccount,
                    'posts' => $group,
                    'postsLabel' => trans_choice('mail.post_at_risk.posts_label', $postCount, [
                        'count' => $postCount,
                        'times' => $times,
                        'timezone' => RecipientTime::timezone($recipient),
                    ], $this->locale),
                ];
            })->values();
    }

    private function subjectFor(int $count): string
    {
        return trans_choice('mail.post_at_risk.subject', $count, [
            'count' => $count,
            'workspace' => $this->workspace->name,
        ], $this->locale);
    }

    public function attachments(): array
    {
        return [];
    }
}
