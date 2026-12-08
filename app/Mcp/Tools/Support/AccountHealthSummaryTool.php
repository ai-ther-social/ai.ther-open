<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Enums\Post\PublishStatus;
use App\Enums\Post\Status as PostStatus;
use App\Enums\SocialAccount\Status as SocialAccountStatus;
use App\Enums\Webhook\Status as WebhookStatus;
use App\Models\AccessToken;
use App\Models\Account;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Webhook;
use App\Support\Mcp\SupportActionLinks;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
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
#[Description('Generate an executive support health diagnostic report for an account (by account_id or email), combining billing readiness, expired or disconnected social channels, recent publishing failures, failing or paused webhooks, workspace quota pressure, and prioritized issues with recommended support actions.')]
class AccountHealthSummaryTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'account_id' => ['nullable', 'uuid'],
            'email' => ['nullable', 'string', 'max:255'],
        ]);

        $accountId = $validated['account_id'] ?? null;
        $email = isset($validated['email']) ? trim((string) $validated['email']) : null;

        if (blank($accountId) && blank($email)) {
            return Response::error('Provide either account_id or email.');
        }

        $account = $this->resolveAccount($accountId, $email);

        if (! $account instanceof Account) {
            return Response::error('Account not found.');
        }

        $account->loadMissing(['owner', 'plan', 'subscriptions', 'workspaces:id,account_id']);
        $workspaceIds = $account->workspaces->pluck('id')->all();

        $subscription = $account->subscription(Account::SUBSCRIPTION_NAME);
        $hasAppAccess = $account->hasAppAccess();
        $isPastDue = $account->isPastDue();
        $isOnTrial = $account->isOnTrial();
        $onGracePeriod = (bool) $subscription?->onGracePeriod();
        $planMatchesSubscription = $account->planMatchesSubscription();

        $channels = $workspaceIds === []
            ? collect()
            : SocialAccount::query()->whereIn('workspace_id', $workspaceIds)->get();

        $connectedChannels = $channels->where('status', SocialAccountStatus::Connected)->count();
        $disconnectedChannels = $channels->where('status', SocialAccountStatus::Disconnected)->count();
        $expiredChannels = $channels->where('status', SocialAccountStatus::TokenExpired)->count();

        $failedPostsLast7d = 0;
        $retryingPosts = 0;
        $scheduledPosts = 0;

        if ($workspaceIds !== []) {
            $postBase = Post::query()->whereIn('workspace_id', $workspaceIds);

            $failedPostsLast7d = (clone $postBase)
                ->where('updated_at', '>=', now()->subDays(7))
                ->where(function (Builder $query): void {
                    $query->where('status', PostStatus::Failed)
                        ->orWhereIn('publish_status', [PublishStatus::Failed, PublishStatus::Rejected]);
                })
                ->count();

            $retryingPosts = (clone $postBase)
                ->where('publish_status', PublishStatus::Retrying)
                ->count();

            $scheduledPosts = (clone $postBase)
                ->where('status', PostStatus::Scheduled)
                ->count();
        }

        $webhooks = $workspaceIds === []
            ? collect()
            : Webhook::query()->whereIn('workspace_id', $workspaceIds)->get();

        $pausedWebhooks = $webhooks->where('status', WebhookStatus::Paused)->count();
        $failingWebhooks = $webhooks->filter(fn (Webhook $webhook): bool => $webhook->consecutive_failures > 0)->count();

        $activeApiKeys = $workspaceIds === []
            ? 0
            : AccessToken::query()
                ->personalAccessApiKey()
                ->whereIn('workspace_id', $workspaceIds)
                ->where('revoked', false)
                ->where(function (Builder $expires): void {
                    $expires->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->count();

        $connectedMcpClients = $workspaceIds === []
            ? 0
            : AccessToken::query()
                ->connectedMcpOAuth()
                ->whereIn('workspace_id', $workspaceIds)
                ->count();

        $workspaceLimit = $account->workspaceLimit();
        $workspaceCount = count($workspaceIds);
        $quotaReached = $workspaceLimit !== null && $workspaceCount >= $workspaceLimit;
        $pendingInvites = $account->invites()->whereNull('accepted_at')->count();

        /** @var list<array{severity: string, code: string, summary: string}> $issues */
        $issues = [];
        /** @var list<string> $recommendedActions */
        $recommendedActions = [];

        if (! $hasAppAccess) {
            $issues[] = [
                'severity' => 'critical',
                'code' => 'no_app_access',
                'summary' => 'Account currently has no active subscription or trial giving app access.',
            ];
            $recommendedActions[] = 'Check billing status with inspect-billing-tool and guide the owner to update payment or start a subscription.';
        }

        if ($isPastDue) {
            $issues[] = [
                'severity' => 'critical',
                'code' => 'subscription_past_due',
                'summary' => 'Subscription renewal payment is past due.',
            ];
            $recommendedActions[] = 'Direct the account owner to the Billing portal to update their payment method and settle the overdue invoice.';
        }

        if ($onGracePeriod) {
            $issues[] = [
                'severity' => 'warning',
                'code' => 'subscription_on_grace_period',
                'summary' => 'Subscription is canceled and running on its grace period.',
            ];
            $recommendedActions[] = 'Confirm whether the customer intended to cancel and offer to resume the subscription before ends_at.';
        }

        if ($expiredChannels > 0) {
            $issues[] = [
                'severity' => $connectedChannels === 0 ? 'critical' : 'warning',
                'code' => 'expired_social_tokens',
                'summary' => "{$expiredChannels} social channel(s) have expired OAuth tokens.",
            ];
            $recommendedActions[] = 'Use inspect-social-accounts-tool to identify expired channels and ask a workspace admin to reconnect them.';
        }

        if ($disconnectedChannels > 0) {
            $issues[] = [
                'severity' => $connectedChannels === 0 ? 'critical' : 'warning',
                'code' => 'disconnected_social_channels',
                'summary' => "{$disconnectedChannels} social channel(s) are disconnected.",
            ];
            $recommendedActions[] = 'Review disconnected channel error_message values and have the customer re-authorize the affected networks.';
        }

        if ($failedPostsLast7d > 0) {
            $issues[] = [
                'severity' => 'warning',
                'code' => 'recent_post_failures',
                'summary' => "{$failedPostsLast7d} post(s) failed or were rejected in the last 7 days.",
            ];
            $recommendedActions[] = 'Run inspect-post-failures-tool to inspect platform error_message and error_context details.';
        }

        if ($pausedWebhooks > 0 || $failingWebhooks > 0) {
            $issues[] = [
                'severity' => 'warning',
                'code' => 'webhook_delivery_issues',
                'summary' => "{$pausedWebhooks} paused and {$failingWebhooks} failing webhook(s) detected.",
            ];
            $recommendedActions[] = 'Run inspect-integrations-tool to review failed webhook delivery statuses and verify the customer endpoint.';
        }

        if ($quotaReached) {
            $issues[] = [
                'severity' => 'info',
                'code' => 'workspace_quota_reached',
                'summary' => "Workspace quota reached ({$workspaceCount}/{$workspaceLimit}).",
            ];
            $recommendedActions[] = 'If the customer needs another workspace, explain plan upgrade options.';
        }

        $severityRank = ['critical' => 0, 'warning' => 1, 'info' => 2];
        usort($issues, fn (array $a, array $b): int => ($severityRank[$a['severity']] ?? 9) <=> ($severityRank[$b['severity']] ?? 9));

        $healthStatus = 'healthy';

        foreach ($issues as $issue) {
            if ($issue['severity'] === 'critical') {
                $healthStatus = 'critical';
                break;
            }

            if ($issue['severity'] === 'warning') {
                $healthStatus = 'warning';
            }
        }

        return Response::structured([
            'account' => [
                'id' => $account->id,
                'name' => $account->name,
                'owner_email' => $account->owner?->email,
                'owner_locale' => $account->owner?->preferredLocale(),
                'plan_slug' => $account->plan?->slug?->value,
                'plan_name' => $account->plan?->name,
                'lifecycle_stage' => $account->lifecycle_stage?->value,
                'created_at' => $account->created_at?->toIso8601String(),
            ],
            'health_status' => $healthStatus,
            'billing' => [
                'has_app_access' => $hasAppAccess,
                'subscription_status' => $account->subscriptionStatus(),
                'is_past_due' => $isPastDue,
                'is_on_trial' => $isOnTrial,
                'active_trial_ends_at' => $account->activeTrialEndsAt()?->toIso8601String(),
                'on_grace_period' => $onGracePeriod,
                'plan_matches_subscription' => $planMatchesSubscription,
            ],
            'channels' => [
                'total' => $channels->count(),
                'connected' => $connectedChannels,
                'disconnected' => $disconnectedChannels,
                'token_expired' => $expiredChannels,
            ],
            'publishing' => [
                'failed_posts_last_7d' => $failedPostsLast7d,
                'retrying_posts' => $retryingPosts,
                'scheduled_posts' => $scheduledPosts,
            ],
            'integrations' => [
                'total_webhooks' => $webhooks->count(),
                'paused_webhooks' => $pausedWebhooks,
                'failing_webhooks' => $failingWebhooks,
                'active_api_keys' => $activeApiKeys,
                'connected_mcp_clients' => $connectedMcpClients,
            ],
            'workspaces' => [
                'current_count' => $workspaceCount,
                'limit' => $workspaceLimit,
                'quota_reached' => $quotaReached,
                'pending_invites' => $pendingInvites,
            ],
            'issues' => $issues,
            'recommended_actions' => array_values(array_unique($recommendedActions)),
            'action_links' => SupportActionLinks::all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Exact account UUID.'),
            'email' => $schema->string()->description('Customer email address to resolve the account from.'),
        ];
    }

    private function resolveAccount(?string $accountId, ?string $email): ?Account
    {
        if (filled($accountId)) {
            return Account::query()->find($accountId);
        }

        if (blank($email)) {
            return null;
        }

        $user = User::query()
            ->where('email', Str::lower($email))
            ->first()
            ?? User::query()->whereLike('email', "%{$email}%")->first();

        if (! $user instanceof User) {
            return null;
        }

        if (filled($user->account_id)) {
            return Account::query()->find($user->account_id);
        }

        return Account::query()->where('owner_id', $user->id)->first();
    }
}
