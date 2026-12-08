<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Enums\SocialAccount\Status;
use App\Models\Account;
use App\Models\SocialAccount;
use App\Models\Workspace;
use Illuminate\Contracts\JsonSchema\JsonSchema;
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
#[Description('Inspect connected social channels for an account or workspace, including platform, username, connection status (connected, disconnected, token_expired), token expiration, error messages, and verification timestamps. Never exposes OAuth tokens.')]
class InspectSocialAccountsTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'account_id' => ['nullable', 'uuid'],
            'workspace_id' => ['nullable', 'uuid'],
        ]);

        $accountId = $validated['account_id'] ?? null;
        $workspaceId = $validated['workspace_id'] ?? null;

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

        $socialAccounts = $workspaceIds === []
            ? collect()
            : SocialAccount::query()
                ->with('workspace:id,name')
                ->whereIn('workspace_id', $workspaceIds)
                ->get();

        $connectedCount = $socialAccounts->where('status', Status::Connected)->count();
        $disconnectedCount = $socialAccounts->where('status', Status::Disconnected)->count();
        $tokenExpiredCount = $socialAccounts->where('status', Status::TokenExpired)->count();

        return Response::structured([
            'scope' => [
                'account_id' => $accountId,
                'workspace_id' => $workspaceId,
            ],
            'summary' => [
                'total' => $socialAccounts->count(),
                'connected' => $connectedCount,
                'disconnected' => $disconnectedCount,
                'token_expired' => $tokenExpiredCount,
            ],
            'social_accounts' => $socialAccounts->map(fn (SocialAccount $channel): array => [
                'id' => $channel->id,
                'workspace_id' => $channel->workspace_id,
                'workspace_name' => $channel->workspace?->name,
                'platform' => $channel->platform->value,
                'platform_user_id' => $channel->platform_user_id,
                'username' => $channel->username,
                'display_name' => $channel->display_name,
                'status' => $channel->status->value,
                'token_expires_at' => $channel->token_expires_at?->toIso8601String(),
                'token_is_expired' => $channel->token_expires_at !== null && $channel->token_expires_at->isPast(),
                'error_message' => $channel->error_message,
                'last_verified_at' => $channel->last_verified_at?->toIso8601String(),
                'last_used_at' => $channel->last_used_at?->toIso8601String(),
                'disconnected_at' => $channel->disconnected_at?->toIso8601String(),
                'timezone' => $channel->timezone,
                'created_at' => $channel->created_at?->toIso8601String(),
            ])->values()->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Account UUID to list channels across all its workspaces.'),
            'workspace_id' => $schema->string()->description('Workspace UUID to list channels for a specific workspace.'),
        ];
    }
}
