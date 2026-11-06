<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Enums\UserWorkspace\Role;
use App\Models\AccessToken;
use App\Models\AiUsageLog;
use App\Models\Automation;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonInterface;

class ExportUserData
{
    /**
     * Build a portable export without serializing models, credentials, or
     * workspace data that belongs to other people.
     *
     * @return array<string, mixed>
     */
    public static function execute(User $user): array
    {
        $user->loadMissing('notificationPreference');

        return [
            'exported_at' => now()->toISOString(),
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => self::date($user->email_verified_at),
                'created_at' => self::date($user->created_at),
                'updated_at' => self::date($user->updated_at),
                'registration_ip' => $user->registration_ip,
                'persona' => self::optionalAttribute($user, 'persona')?->value,
                'goals' => self::optionalAttribute($user, 'goals'),
                'referral_source' => self::optionalAttribute($user, 'referral_source')?->value,
                'connected_sign_in_providers' => [
                    'google' => $user->google_id !== null,
                    'github' => $user->github_id !== null,
                ],
                'has_password' => $user->password !== null,
            ],
            'notification_preferences' => $user->notificationPreference?->only([
                'post_published',
                'post_failed',
                'account_disconnected',
                'mentioned_in_comment',
            ]),
            'workspace_memberships' => $user->accountWorkspaces()->get()->map(fn (Workspace $workspace): array => [
                'workspace_id' => $workspace->id,
                'name' => $workspace->name,
                'role' => $workspace->pivot->is_admin
                    ? Role::Admin->value
                    : ($workspace->pivot->requires_approval ? Role::Viewer->value : Role::Member->value),
                'joined_at' => self::date($workspace->pivot->created_at),
            ])->values()->all(),
            'posts' => Post::query()
                ->where('user_id', $user->id)
                ->get(['id', 'workspace_id', 'content', 'media', 'status', 'created_via', 'scheduled_at', 'published_at', 'created_at', 'updated_at'])
                ->map(fn (Post $post): array => [
                    'id' => $post->id,
                    'workspace_id' => $post->workspace_id,
                    'content' => $post->content,
                    'media' => $post->media,
                    'status' => $post->status?->value,
                    'created_via' => $post->created_via?->value,
                    'scheduled_at' => self::date($post->scheduled_at),
                    'published_at' => self::date($post->published_at),
                    'created_at' => self::date($post->created_at),
                    'updated_at' => self::date($post->updated_at),
                ])->values()->all(),
            'automations' => Automation::query()
                ->where('user_id', $user->id)
                ->get(['id', 'workspace_id', 'name', 'status', 'trigger_type', 'activated_at', 'paused_at', 'created_at', 'updated_at'])
                ->map(fn (Automation $automation): array => [
                    'id' => $automation->id,
                    'workspace_id' => $automation->workspace_id,
                    'name' => $automation->name,
                    'status' => $automation->status?->value,
                    'trigger_type' => $automation->trigger_type,
                    'activated_at' => self::date($automation->activated_at),
                    'paused_at' => self::date($automation->paused_at),
                    'created_at' => self::date($automation->created_at),
                    'updated_at' => self::date($automation->updated_at),
                ])->values()->all(),
            'ai_usage' => $user->account_id === null ? [] : AiUsageLog::query()
                ->where('user_id', $user->id)
                ->get(['id', 'workspace_id', 'post_id', 'type', 'provider', 'model', 'prompt_tokens', 'completion_tokens', 'total_tokens', 'credits', 'created_at'])
                ->map(fn (AiUsageLog $usage): array => [
                    'id' => $usage->id,
                    'workspace_id' => $usage->workspace_id,
                    'post_id' => $usage->post_id,
                    'type' => $usage->type?->value,
                    'provider' => $usage->provider,
                    'model' => $usage->model,
                    'prompt_tokens' => $usage->prompt_tokens,
                    'completion_tokens' => $usage->completion_tokens,
                    'total_tokens' => $usage->total_tokens,
                    'credits' => $usage->credits,
                    'created_at' => self::date($usage->created_at),
                ])->values()->all(),
            'api_access' => AccessToken::query()
                ->where('user_id', $user->id)
                ->get(['id', 'client_id', 'workspace_id', 'name', 'scopes', 'revoked', 'expires_at', 'last_used_at', 'created_at'])
                ->map(fn (AccessToken $token): array => [
                    'id' => $token->id,
                    'client_id' => $token->client_id,
                    'workspace_id' => $token->workspace_id,
                    'name' => $token->name,
                    'scopes' => $token->scopes,
                    'revoked' => $token->revoked,
                    'expires_at' => self::date($token->expires_at),
                    'last_used_at' => self::date($token->last_used_at),
                    'created_at' => self::date($token->created_at),
                ])->values()->all(),
            'profile_media' => $user->media()
                ->where('collection', 'avatar')
                ->get(['id', 'collection', 'original_filename', 'mime_type', 'size', 'meta', 'created_at'])
                ->map(fn (Media $media): array => [
                    'id' => $media->id,
                    'collection' => $media->collection,
                    'original_filename' => $media->original_filename,
                    'mime_type' => $media->mime_type,
                    'size' => $media->size,
                    'meta' => $media->meta,
                    'created_at' => self::date($media->created_at),
                ])->values()->all(),
        ];
    }

    /**
     * Read a cast attribute that may be absent from the hydrated model.
     *
     * Partially-selected or factory-created models can omit columns that
     * exist in the schema, and Eloquent throws when reading a missing
     * primitive/enum cast. Read the raw attribute bag first and fall back to
     * null so the export never fails on an unavailable column.
     */
    private static function optionalAttribute(User $user, string $key): mixed
    {
        if (! array_key_exists($key, $user->getAttributes())) {
            return null;
        }

        return $user->getAttribute($key);
    }

    private static function date(?CarbonInterface $date): ?string
    {
        return $date?->toISOString();
    }
}
