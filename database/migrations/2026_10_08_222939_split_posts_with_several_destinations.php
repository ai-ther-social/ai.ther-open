<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * The fork let one post carry several destinations (`post_platforms`), while
     * the upstream gives every post exactly one (`posts.social_account_id`,
     * `posts.platform`, ...). This is the fork's bridge between the two: every
     * destination that has to survive the merge becomes its own post, and the
     * upstream's `2026_10_08_222940` preparation then finds the single
     * destination it requires.
     *
     * A destination survives when the composer left it enabled, or when it
     * published something (its history outlives the checkbox). The rest are
     * left on the original post on purpose: `222940` deletes destinations that
     * were switched off before they ever ran, and the post follows the rules
     * it already applies to a post without a destination.
     *
     * The post that stays is the original row, so its id (and every link,
     * automation run and webhook that points at it) keeps working. Every clone
     * copies the content, the schedule, the labels, the notes and its own copy
     * of the media rows — a `medias` copy shares the file path, which the file
     * deletion already guards by reference count, so deleting one post of the
     * group never takes the picture away from its siblings.
     *
     * Each moved destination drags its quota ledger with it: the entries of
     * `publication_quota_entries` follow the destination to the post that now
     * owns it, which is what the ledger keys on after the merge.
     *
     * Safe to run again: a post is only split while it still has more than one
     * surviving destination, and the clones are ordinary posts afterwards.
     */
    public function up(): void
    {
        if (! Schema::hasTable('post_platforms')) {
            return;
        }

        DB::transaction(function (): void {
            $this->splitPostsWithSeveralDestinations();
        });
    }

    private function splitPostsWithSeveralDestinations(): void
    {
        DB::table('post_platforms')
            ->select('post_id')
            ->where(fn (Builder $survives) => $survives
                ->where('enabled', true)
                ->orWhere('status', 'published'))
            ->groupBy('post_id')
            ->havingRaw('count(*) > 1')
            ->orderBy('post_id')
            ->pluck('post_id')
            ->chunk(100)
            ->each(function (Collection $postIds): void {
                foreach ($postIds as $postId) {
                    $this->splitPost((string) $postId);
                }
            });
    }

    private function splitPost(string $postId): void
    {
        $post = DB::table('posts')->where('id', $postId)->first();

        if ($post === null) {
            return;
        }

        $survivors = DB::table('post_platforms')
            ->where('post_id', $postId)
            ->where(fn (Builder $survives) => $survives
                ->where('enabled', true)
                ->orWhere('status', 'published'))
            ->orderBy('id')
            ->get();

        if ($survivors->count() <= 1) {
            return;
        }

        $groupId = $post->post_group_id ?? (string) Str::uuid7();

        DB::table('posts')->where('id', $postId)->update(['post_group_id' => $groupId]);

        $this->settle($postId, $survivors->first(), $post);

        foreach ($survivors->skip(1) as $destination) {
            $cloneId = (string) Str::uuid7();

            $this->clonePost($post, $cloneId, $groupId, $destination);
            $this->copyMedia($postId, $cloneId);
            $this->copyLabels($postId, $cloneId);
            $this->copyNotes($postId, $cloneId);

            DB::table('post_platforms')->where('id', $destination->id)->update(['post_id' => $cloneId]);
            $this->moveQuotaEntries((string) $destination->id, $cloneId);
        }
    }

    /**
     * Writes the post row the way the destination it keeps left it. A settled
     * destination (published or failed) decides the post's status and publish
     * time; one still in flight leaves the post's own status and schedule
     * alone, so the scheduler picks the post up as it would have.
     */
    private function settle(string $postId, object $destination, object $post): void
    {
        $attributes = [];

        if ($destination->status === 'published') {
            $attributes = [
                'status' => 'published',
                'published_at' => $post->published_at ?? $destination->published_at,
            ];
        } elseif (in_array($destination->status, ['failed', 'rejected'], true)) {
            $attributes = [
                'status' => 'failed',
                'published_at' => $destination->published_at,
            ];
        }

        if ($attributes !== []) {
            DB::table('posts')->where('id', $postId)->update($attributes);
        }
    }

    private function clonePost(object $post, string $cloneId, string $groupId, object $destination): void
    {
        $settled = in_array($destination->status, ['published', 'failed', 'rejected'], true);

        $status = match (true) {
            $destination->status === 'published' => 'published',
            in_array($destination->status, ['failed', 'rejected'], true) => 'failed',
            default => $post->status,
        };

        DB::table('posts')->insert([
            'id' => $cloneId,
            'workspace_id' => $post->workspace_id,
            'post_group_id' => $groupId,
            'user_id' => $post->user_id,
            'content' => $post->content,
            'media' => $post->media,
            'status' => $status,
            'schedule_mode' => $post->schedule_mode,
            'recurrence_interval' => $post->recurrence_interval,
            'recurrence_frequency' => $post->recurrence_frequency,
            'recurrence_remaining' => $post->recurrence_remaining,
            'recurrence_anchor_at' => $post->recurrence_anchor_at,
            'recurrence_origin_at' => $post->recurrence_origin_at,
            'created_via' => $post->created_via,
            'origin' => $post->origin,
            'scheduled_at' => $post->scheduled_at,
            'published_at' => match (true) {
                $destination->status === 'published' => $post->published_at ?? $destination->published_at,
                $settled => $destination->published_at,
                default => $post->published_at,
            },
            'approval_requested_at' => $post->approval_requested_at,
            'approval_requested_by' => $post->approval_requested_by,
            'approved_by' => $post->approved_by,
            'approved_at' => $post->approved_at,
            'approval_queue_position' => $post->approval_queue_position,
            'created_at' => $post->created_at,
            'updated_at' => $post->updated_at,
        ]);
    }

    /**
     * Gives the clone its own `medias` rows. They share the file path: the
     * deletion path only removes a file no row references any more, and
     * `posts.media` carries the row id, so every item has to be rewritten to
     * the clone's own row (the thread replies' media too).
     */
    private function copyMedia(string $postId, string $cloneId): void
    {
        $rows = DB::table('medias')->where('post_id', $postId)->orderBy('order')->orderBy('id')->get();

        if ($rows->isEmpty()) {
            return;
        }

        $map = [];

        foreach ($rows as $row) {
            $copyId = (string) Str::uuid7();
            $map[$row->id] = $copyId;

            DB::table('medias')->insert([
                'id' => $copyId,
                'group_id' => $row->group_id,
                'mediable_type' => $row->mediable_type,
                'mediable_id' => $row->mediable_type === 'post' ? $cloneId : $row->mediable_id,
                'post_id' => $cloneId,
                'idea_id' => null,
                'rss_feed_item_id' => $row->rss_feed_item_id,
                'workspace_id' => $row->workspace_id,
                'collection' => $row->collection,
                'type' => $row->type,
                'path' => $row->path,
                'original_filename' => $row->original_filename,
                'mime_type' => $row->mime_type,
                'size' => $row->size,
                'order' => $row->order,
                // `upload_token` is unique: it belongs to the upload, not the post.
                'upload_token' => null,
                'meta' => $row->meta,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }

        $post = DB::table('posts')->where('id', $cloneId)->first(['media', 'meta']);

        if ($post === null) {
            return;
        }

        DB::table('posts')->where('id', $cloneId)->update([
            'media' => $this->rewriteJson($post->media, $map),
            'meta' => $this->rewriteJson($post->meta, $map),
        ]);
    }

    /**
     * @param  array<string, string>  $map  old media id => clone's media id
     */
    private function rewriteJson(mixed $value, array $map): ?string
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;

        if (! is_array($decoded)) {
            return is_string($value) ? $value : null;
        }

        return (string) json_encode($this->rewriteIds($decoded, $map));
    }

    /**
     * @param  array<mixed>  $value
     * @param  array<string, string>  $map
     * @return array<mixed>
     */
    private function rewriteIds(array $value, array $map): array
    {
        foreach ($value as $key => $item) {
            if ($key === 'id' && is_string($item) && isset($map[$item])) {
                $value[$key] = $map[$item];

                continue;
            }

            if (is_array($item)) {
                $value[$key] = $this->rewriteIds($item, $map);
            }
        }

        return $value;
    }

    private function copyLabels(string $postId, string $cloneId): void
    {
        $rows = DB::table('post_workspace_label')->where('post_id', $postId)->get();

        foreach ($rows as $row) {
            DB::table('post_workspace_label')->insert([
                'post_id' => $cloneId,
                'workspace_label_id' => $row->workspace_label_id,
            ]);
        }
    }

    private function copyNotes(string $postId, string $cloneId): void
    {
        $rows = DB::table('post_notes')->where('post_id', $postId)->orderBy('id')->get();

        foreach ($rows as $row) {
            DB::table('post_notes')->insert([
                'id' => (string) Str::uuid7(),
                'post_id' => $cloneId,
                'user_id' => $row->user_id,
                'body' => $row->body,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }
    }

    /**
     * The ledger follows its destination: the entries that reserved a credit
     * for this destination now belong to the post that owns it.
     */
    private function moveQuotaEntries(string $postPlatformId, string $cloneId): void
    {
        if (! DB::getSchemaBuilder()->hasColumn('publication_quota_entries', 'post_platform_id')) {
            return;
        }

        DB::table('publication_quota_entries')
            ->where('post_platform_id', $postPlatformId)
            ->update(['post_id' => $cloneId]);
    }
};
