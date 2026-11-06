<?php

declare(strict_types=1);

namespace App\Actions\Post;

use App\Enums\Post\CreatedVia;
use App\Enums\Post\Status as PostStatus;
use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

/**
 * Single-post creator kept for the callers that still speak the fork's shape
 * (`platforms[]` with `social_account_id` + `content_type`).
 *
 * The upstream replaced the `post_platforms` table with a destination list on
 * `posts`, so this is now a thin adapter over {@see CreatePosts}: the platform
 * list becomes `destinations[]`, and a post with no platform keeps the draft
 * shape the automation node relies on.
 */
class CreatePost
{
    /**
     * @param  array{
     *     content?: ?string,
     *     media?: array<int, mixed>,
     *     scheduled_at?: ?string,
     *     created_via?: ?CreatedVia,
     *     platforms?: array<int, array{social_account_id: string, content_type?: string, meta?: array<string, mixed>}>,
     *     label_ids?: array<int, string>
     * }  $data
     */
    public static function execute(Workspace $workspace, User $user, array $data): Post
    {
        $destinations = collect(data_get($data, 'platforms', []))
            ->filter(fn (array $platform): bool => filled(data_get($platform, 'social_account_id')))
            ->map(fn (array $platform): array => array_filter([
                'social_account_id' => data_get($platform, 'social_account_id'),
                'content_type' => data_get($platform, 'content_type'),
                'meta' => data_get($platform, 'meta'),
            ], fn (mixed $value): bool => $value !== null))
            ->values()
            ->all();

        if ($destinations !== []) {
            return CreatePosts::execute($workspace, $user, [
                'status' => PostStatus::Draft->value,
                'content' => data_get($data, 'content', ''),
                'media' => data_get($data, 'media', []),
                'destinations' => $destinations,
                'created_via' => data_get($data, 'created_via'),
                'label_ids' => data_get($data, 'label_ids', []),
            ])->firstOrFail();
        }

        return DB::transaction(function () use ($workspace, $user, $data): Post {
            $post = $workspace->posts()->create([
                'user_id' => $user->id,
                'content' => data_get($data, 'content', ''),
                'media' => data_get($data, 'media', []),
                'status' => PostStatus::Draft,
                'created_via' => data_get($data, 'created_via'),
                'scheduled_at' => data_get($data, 'scheduled_at'),
            ]);

            if ($labelIds = data_get($data, 'label_ids')) {
                $post->labels()->sync($labelIds);
            }

            return $post;
        });
    }
}
