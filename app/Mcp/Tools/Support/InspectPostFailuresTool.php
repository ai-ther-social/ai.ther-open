<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Enums\Post\PublishStatus;
use App\Enums\Post\Status as PostStatus;
use App\Models\Account;
use App\Models\Post;
use App\Models\Workspace;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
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
#[Description('Inspect recent failed, retrying, or scheduled posts for an account or workspace, including platform, content_type, status, publish_status, error_message, error_context, scheduled_at, and retry_at.')]
class InspectPostFailuresTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'account_id' => ['nullable', 'uuid'],
            'workspace_id' => ['nullable', 'uuid'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $accountId = $validated['account_id'] ?? null;
        $workspaceId = $validated['workspace_id'] ?? null;
        $limit = (int) ($validated['limit'] ?? 20);

        if (blank($accountId) && blank($workspaceId)) {
            return Response::error('Provide either account_id or workspace_id.');
        }

        $workspaceIds = [];

        if (filled($workspaceId)) {
            $workspace = Workspace::query()->find($workspaceId);

            if (! $workspace instanceof Workspace) {
                return Response::error('Workspace not found.');
            }

            if (filled($accountId) && $workspace->account_id !== $accountId) {
                return Response::error('Workspace does not belong to the specified account.');
            }

            $workspaceIds = [$workspace->id];
        } else {
            $account = Account::query()->with('workspaces:id,account_id')->find($accountId);

            if (! $account instanceof Account) {
                return Response::error('Account not found.');
            }

            $workspaceIds = $account->workspaces->pluck('id')->all();
        }

        if ($workspaceIds === []) {
            return Response::structured([
                'scope' => [
                    'account_id' => $accountId,
                    'workspace_id' => $workspaceId,
                ],
                'summary' => [
                    'failed' => 0,
                    'retrying' => 0,
                    'scheduled' => 0,
                ],
                'posts' => [],
            ]);
        }

        $baseQuery = Post::query()->whereIn('workspace_id', $workspaceIds);

        $failedCount = (clone $baseQuery)
            ->where(function (Builder $query): void {
                $query->where('status', PostStatus::Failed)
                    ->orWhereIn('publish_status', [PublishStatus::Failed, PublishStatus::Rejected]);
            })
            ->count();

        $retryingCount = (clone $baseQuery)
            ->where('publish_status', PublishStatus::Retrying)
            ->count();

        $scheduledCount = (clone $baseQuery)
            ->where('status', PostStatus::Scheduled)
            ->count();

        $posts = (clone $baseQuery)
            ->with('workspace:id,name')
            ->where(function (Builder $query): void {
                $query->whereIn('status', [PostStatus::Failed, PostStatus::Scheduled, PostStatus::Publishing])
                    ->orWhereIn('publish_status', [PublishStatus::Failed, PublishStatus::Retrying, PublishStatus::Rejected]);
            })
            ->latest('updated_at')
            ->limit($limit)
            ->get();

        return Response::structured([
            'scope' => [
                'account_id' => $accountId,
                'workspace_id' => $workspaceId,
            ],
            'summary' => [
                'failed' => $failedCount,
                'retrying' => $retryingCount,
                'scheduled' => $scheduledCount,
            ],
            'posts' => $posts->map(fn (Post $post): array => [
                'id' => $post->id,
                'workspace_id' => $post->workspace_id,
                'workspace_name' => $post->workspace?->name,
                'social_account_id' => $post->social_account_id,
                'platform' => $post->platform?->value,
                'platform_username' => $post->platform_username,
                'content_type' => $post->content_type?->value,
                'status' => $post->status?->value,
                'publish_status' => $post->publish_status?->value,
                'error_message' => $post->error_message,
                'error_context' => $post->error_context,
                'scheduled_at' => $post->scheduled_at?->toIso8601String(),
                'retry_at' => $post->retry_at?->toIso8601String(),
                'submitted_at' => $post->submitted_at?->toIso8601String(),
                'updated_at' => $post->updated_at?->toIso8601String(),
                'created_via' => $post->created_via?->value,
            ])->values()->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Account UUID to inspect post failures and queue state across all workspaces.'),
            'workspace_id' => $schema->string()->description('Workspace UUID to inspect post failures and queue state for a specific workspace.'),
            'limit' => $schema->integer()->description('Maximum number of posts to return (1-100, default 20).'),
        ];
    }
}
