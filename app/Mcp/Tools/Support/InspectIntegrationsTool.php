<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Enums\Webhook\Status as WebhookStatus;
use App\Models\AccessToken;
use App\Models\Account;
use App\Models\Webhook;
use App\Models\WebhookLog;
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
#[Description('Inspect webhooks (active/paused, consecutive failures, recent failed delivery logs) and developer integration metadata (active REST API keys and connected MCP OAuth clients) for an account or workspace. Never exposes secrets or raw tokens.')]
class InspectIntegrationsTool extends Tool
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

        $webhooks = $workspaceIds === []
            ? collect()
            : Webhook::query()
                ->with('workspace:id,name')
                ->whereIn('workspace_id', $workspaceIds)
                ->latest('created_at')
                ->get();

        $webhookIds = $webhooks->pluck('id')->all();

        $recentFailedLogs = $webhookIds === []
            ? collect()
            : WebhookLog::query()
                ->whereIn('webhook_id', $webhookIds)
                ->whereNotNull('failed_at')
                ->latest('failed_at')
                ->limit(25)
                ->get();

        $apiKeys = $workspaceIds === []
            ? collect()
            : AccessToken::query()
                ->personalAccessApiKey()
                ->whereIn('workspace_id', $workspaceIds)
                ->where('revoked', false)
                ->where(function (Builder $expires): void {
                    $expires->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->latest('created_at')
                ->get();

        $mcpConnections = $workspaceIds === []
            ? collect()
            : AccessToken::query()
                ->connectedMcpOAuth()
                ->with('client:id,name')
                ->whereIn('workspace_id', $workspaceIds)
                ->latest('created_at')
                ->get();

        return Response::structured([
            'scope' => [
                'account_id' => $accountId,
                'workspace_id' => $workspaceId,
            ],
            'webhooks' => [
                'summary' => [
                    'total' => $webhooks->count(),
                    'enabled' => $webhooks->where('status', WebhookStatus::Enabled)->count(),
                    'paused' => $webhooks->where('status', WebhookStatus::Paused)->count(),
                    'disabled' => $webhooks->where('status', WebhookStatus::Disabled)->count(),
                    'with_failures' => $webhooks->filter(fn (Webhook $webhook): bool => $webhook->consecutive_failures > 0)->count(),
                ],
                'items' => $webhooks->map(fn (Webhook $webhook): array => [
                    'id' => $webhook->id,
                    'workspace_id' => $webhook->workspace_id,
                    'workspace_name' => $webhook->workspace?->name,
                    'endpoint' => $webhook->endpoint,
                    'events' => $webhook->events ?? [],
                    'status' => $webhook->status->value,
                    'consecutive_failures' => $webhook->consecutive_failures,
                    'paused_at' => $webhook->paused_at?->toIso8601String(),
                    'last_sent_at' => $webhook->last_sent_at?->toIso8601String(),
                    'created_at' => $webhook->created_at?->toIso8601String(),
                ])->values()->all(),
                'recent_failed_logs' => $recentFailedLogs->map(fn (WebhookLog $log): array => [
                    'id' => $log->id,
                    'webhook_id' => $log->webhook_id,
                    'event_type' => $log->event_type,
                    'response_status' => $log->response_status,
                    'attempts' => $log->attempts,
                    'failed_at' => $log->failed_at?->toIso8601String(),
                    'delivered_at' => $log->delivered_at?->toIso8601String(),
                    'created_at' => $log->created_at?->toIso8601String(),
                ])->values()->all(),
            ],
            'api_keys' => [
                'active_count' => $apiKeys->count(),
                'items' => $apiKeys->map(fn (AccessToken $token): array => [
                    'id' => $token->id,
                    'name' => $token->name,
                    'workspace_id' => $token->workspace_id,
                    'user_id' => $token->user_id,
                    'scopes' => $token->scopes ?? [],
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'expires_at' => $token->expires_at?->toIso8601String(),
                    'created_at' => $token->created_at?->toIso8601String(),
                ])->values()->all(),
            ],
            'mcp_oauth_connections' => [
                'connected_count' => $mcpConnections->count(),
                'items' => $mcpConnections->map(fn (AccessToken $token): array => [
                    'id' => $token->id,
                    'name' => $token->name,
                    'client_name' => $token->client?->name,
                    'workspace_id' => $token->workspace_id,
                    'user_id' => $token->user_id,
                    'scopes' => $token->scopes ?? [],
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'expires_at' => $token->expires_at?->toIso8601String(),
                    'created_at' => $token->created_at?->toIso8601String(),
                ])->values()->all(),
            ],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Account UUID to inspect webhooks, API keys, and MCP OAuth connections.'),
            'workspace_id' => $schema->string()->description('Workspace UUID to inspect webhooks, API keys, and MCP OAuth connections.'),
        ];
    }
}
