<?php

declare(strict_types=1);

use App\Enums\Account\LifecycleStage;
use App\Enums\Billing\RefundRequestStatus;
use App\Enums\Mcp\Method;
use App\Enums\Plan\Slug as PlanSlug;
use App\Enums\Post\PublishStatus;
use App\Enums\Post\Status as PostStatus;
use App\Enums\PostPlatform\ContentType;
use App\Enums\SocialAccount\Platform;
use App\Enums\SocialAccount\Status as SocialAccountStatus;
use App\Enums\User\Locale;
use App\Enums\Webhook\Status as WebhookStatus;
use App\Mcp\Servers\SupportServer;
use App\Mcp\Tools\Support\AccountHealthSummaryTool;
use App\Mcp\Tools\Support\CreateRefundRequestTool;
use App\Mcp\Tools\Support\GetActionLinksTool;
use App\Mcp\Tools\Support\InspectBillingTool;
use App\Mcp\Tools\Support\InspectIntegrationsTool;
use App\Mcp\Tools\Support\InspectInvoicesAndRefundsTool;
use App\Mcp\Tools\Support\InspectPostFailuresTool;
use App\Mcp\Tools\Support\InspectSocialAccountsTool;
use App\Mcp\Tools\Support\InspectWorkspacesTool;
use App\Mcp\Tools\Support\IssueStripeRefundTool;
use App\Mcp\Tools\Support\LookupCustomerTool;
use App\Models\AccessToken;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Invite;
use App\Models\Invoice;
use App\Models\Offer;
use App\Models\Plan;
use App\Models\Post;
use App\Models\RefundRequest;
use App\Models\SocialAccount;
use App\Models\Subscription;
use App\Models\SupportMcpToken;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookLog;
use App\Models\Workspace;
use App\Support\Billing\StripeClientFactory;
use App\Support\Mcp\SupportMcpConfig;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\Fluent\AssertableJson;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Client;
use Stripe\StripeClient;
use Tests\TestCase;

/**
 * @param  array<string, mixed>  $params
 */
function supportMcpHttpCall(TestCase $test, ?string $bearerToken, Method $method, array $params = []): TestResponse
{
    $headers = [
        'Accept' => 'application/json, text/event-stream',
    ];

    if ($bearerToken !== null) {
        $headers['Authorization'] = "Bearer {$bearerToken}";
    }

    return $test->withHeaders($headers)
        ->postJson(route('mcp.support'), [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => $method->value,
            'params' => (object) $params,
        ]);
}

test('support mcp token contract issues, finds active, touches last used, and revokes safely', function () {
    $creator = User::factory()->create();

    ['token' => $token, 'plainTextToken' => $plainText] = SupportMcpToken::issue('Helpdesk Bot', $creator);

    expect($plainText)->toStartWith(SupportMcpToken::TOKEN_PREFIX)
        ->and($token->token_prefix)->toBe(substr($plainText, 0, 16))
        ->and($token->token_hash)->toBe(hash('sha256', $plainText))
        ->and($token->created_by_user_id)->toBe($creator->id)
        ->and($token->isActive())->toBeTrue()
        ->and($token->toArray())->not->toHaveKey('token_hash');

    expect(SupportMcpToken::findActiveByPlainText($plainText)?->id)->toBe($token->id);
    expect(SupportMcpToken::findActiveByPlainText('invalid-token'))->toBeNull();

    $token->touchLastUsed();
    expect($token->fresh()->last_used_at)->not->toBeNull();

    $token->revoke();
    expect($token->fresh()->isActive())->toBeFalse()
        ->and(SupportMcpToken::findActiveByPlainText($plainText))->toBeNull()
        ->and(SupportMcpToken::query()->active()->whereKey($token->id)->exists())->toBeFalse();
});

test('support mcp endpoint returns 401 without token, with invalid token, or with revoked token', function () {
    config(['trypost.support_mcp.enabled' => true]);

    ['token' => $revokedToken, 'plainTextToken' => $revokedPlainText] = SupportMcpToken::issue('Revoked Agent');
    $revokedToken->revoke();

    supportMcpHttpCall($this, null, Method::Initialize, [
        'protocolVersion' => '2025-03-26',
        'capabilities' => (object) [],
        'clientInfo' => ['name' => 'test-client', 'version' => '1.0.0'],
    ])->assertUnauthorized();

    supportMcpHttpCall($this, 'aither_sup_invalid_token', Method::ToolsList)
        ->assertUnauthorized();

    supportMcpHttpCall($this, $revokedPlainText, Method::ToolsList)
        ->assertUnauthorized();
});

test('support mcp endpoint returns 503 when disabled via config', function () {
    config(['trypost.support_mcp.enabled' => false]);

    ['plainTextToken' => $plainText] = SupportMcpToken::issue('Helpdesk Agent');

    supportMcpHttpCall($this, $plainText, Method::ToolsList)
        ->assertServiceUnavailable();
});

test('support mcp endpoint handles json-rpc initialize and tools/list with valid bearer token and updates last_used_at', function () {
    config(['trypost.support_mcp.enabled' => true]);

    ['token' => $token, 'plainTextToken' => $plainText] = SupportMcpToken::issue('Zendesk AI');
    expect($token->last_used_at)->toBeNull();

    $initResponse = supportMcpHttpCall($this, $plainText, Method::Initialize, [
        'protocolVersion' => '2025-03-26',
        'capabilities' => (object) [],
        'clientInfo' => ['name' => 'helpdesk-agent', 'version' => '1.0.0'],
    ]);

    $initResponse->assertOk()
        ->assertJsonPath('result.serverInfo.name', 'ai.ther Support MCP')
        ->assertJsonPath('result.serverInfo.version', '1.0.0');

    expect($token->fresh()->last_used_at)->not->toBeNull();

    $listResponse = supportMcpHttpCall($this, $plainText, Method::ToolsList);

    $listResponse->assertOk();
    $tools = collect($listResponse->json('result.tools'));

    expect($tools->pluck('name')->all())->toEqualCanonicalizing([
        'lookup-customer-tool',
        'inspect-billing-tool',
        'inspect-invoices-and-refunds-tool',
        'inspect-workspaces-tool',
        'inspect-social-accounts-tool',
        'inspect-post-failures-tool',
        'inspect-integrations-tool',
        'account-health-summary-tool',
        'get-action-links-tool',
        'create-refund-request-tool',
        'issue-stripe-refund-tool',
    ]);

    foreach ($tools as $tool) {
        $name = $tool['name'];
        expect($tool['annotations']['openWorldHint'] ?? null)->toBeFalse();

        if ($name === 'issue-stripe-refund-tool') {
            expect($tool['annotations']['readOnlyHint'] ?? null)->toBeFalse();
            expect($tool['annotations']['destructiveHint'] ?? null)->toBeTrue();
        } elseif ($name === 'create-refund-request-tool') {
            expect($tool['annotations']['readOnlyHint'] ?? null)->toBeFalse();
            expect($tool['annotations']['destructiveHint'] ?? null)->toBeFalse();
        } else {
            expect($tool['annotations']['readOnlyHint'] ?? null)->toBeTrue();
            expect($tool['annotations']['destructiveHint'] ?? null)->toBeFalse();
        }
    }
});

test('lookup-customer-tool finds accounts by email, account_id, user_id, and stripe_id without leaking secrets', function () {
    $plan = Plan::query()->where('slug', PlanSlug::Anjo)->firstOrFail();
    $plan->update(['name' => 'Anjo', 'workspace_limit' => 3]);
    $owner = User::factory()->create([
        'name' => 'Alice Support',
        'email' => 'alice.support@example.com',
        'locale' => Locale::Spanish,
        'password' => bcrypt('super-secret-password'),
        'remember_token' => 'secret-remember-token',
    ]);
    $account = $owner->account ?? Account::factory()->create(['owner_id' => $owner->id]);
    $account->forceFill([
        'owner_id' => $owner->id,
        'name' => 'Alice Studio',
        'plan_id' => $plan->id,
        'stripe_id' => 'cus_support_12345',
        'lifecycle_stage' => LifecycleStage::Active,
    ])->save();
    $owner->update(['account_id' => $account->id]);
    $account->workspaces()->delete();
    Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $owner->id]);

    $byEmail = SupportServer::tool(LookupCustomerTool::class, ['email' => 'alice.support']);
    $byEmail->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) use ($account, $owner) {
            $json->where('count', 1)
                ->where('accounts.0.id', $account->id)
                ->where('accounts.0.stripe_id', 'cus_support_12345')
                ->where('accounts.0.owner.email', $owner->email)
                ->where('accounts.0.owner.locale', Locale::Spanish->value)
                ->where('accounts.0.plan.slug', PlanSlug::Anjo->value)
                ->where('accounts.0.lifecycle_stage', LifecycleStage::Active->value)
                ->where('accounts.0.workspaces_count', 1)
                ->where('matched_users.0.id', $owner->id)
                ->where('matched_users.0.locale', Locale::Spanish->value)
                ->missing('accounts.0.owner.password')
                ->missing('matched_users.0.password')
                ->missing('matched_users.0.remember_token')
                ->etc();
        });

    $byStripe = SupportServer::tool(LookupCustomerTool::class, ['stripe_id' => 'cus_support_12345']);
    $byStripe->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->where('count', 1)->where('accounts.0.id', $account->id)->etc());

    $byAccountId = SupportServer::tool(LookupCustomerTool::class, ['account_id' => $account->id]);
    $byAccountId->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->where('count', 1)->where('accounts.0.id', $account->id)->etc());

    $byUserId = SupportServer::tool(LookupCustomerTool::class, ['user_id' => $owner->id]);
    $byUserId->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json->where('count', 1)->where('matched_users.0.id', $owner->id)->etc());

    SupportServer::tool(LookupCustomerTool::class, [])->assertHasErrors();
});

test('inspect-billing-tool returns plan, subscriptions, access flags, and offers', function () {
    config(['trypost.self_hosted' => false]);

    $plan = Plan::query()->where('slug', PlanSlug::Querubim)->firstOrFail();
    $plan->update([
        'name' => 'Querubim',
        'stripe_monthly_price_id' => 'price_querubim_monthly',
        'workspace_limit' => 5,
    ]);
    $owner = User::factory()->create(['email' => 'billing@example.com']);
    $account = Account::factory()->create([
        'owner_id' => $owner->id,
        'plan_id' => $plan->id,
        'stripe_id' => 'cus_billing_999',
        'pm_type' => 'visa',
        'pm_last_four' => '4242',
        'first_paid_at' => now()->subMonths(2),
    ]);
    $owner->update(['account_id' => $account->id]);

    Subscription::create([
        'account_id' => $account->id,
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_active_999',
        'stripe_status' => 'active',
        'stripe_price' => 'price_querubim_monthly',
        'quantity' => 1,
        'trial_ends_at' => null,
        'ends_at' => now()->addDays(10),
    ]);

    $offer = Offer::factory()->create([
        'slug' => 'launch-30',
        'stripe_coupon_id' => 'COUPON30',
        'trial_days' => 14,
        'requires_card' => true,
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->addDays(10),
    ]);
    $account->offers()->attach($offer->id, [
        'claimed_at' => now()->subDays(2),
        'redeemed_at' => now()->subDay(),
    ]);

    $response = SupportServer::tool(InspectBillingTool::class, ['account_id' => $account->id]);

    $response->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) use ($account) {
            $json->where('account_id', $account->id)
                ->where('stripe_id', 'cus_billing_999')
                ->where('plan.slug', PlanSlug::Querubim->value)
                ->where('has_app_access', true)
                ->where('is_past_due', false)
                ->where('is_on_trial', false)
                ->where('has_paid_subscription', true)
                ->where('subscriptions.0.stripe_id', 'sub_active_999')
                ->where('subscriptions.0.on_grace_period', true)
                ->where('offers.redeemed.0.slug', 'launch-30')
                ->where('action_links.billing', route('app.billing.index'))
                ->where('action_links.pricing', route('marketing.pricing'))
                ->where('action_links.welcome_plan', route('app.welcome.plan'))
                ->etc();
        });
});

test('inspect-workspaces-tool returns quota, members with roles, and pending invites only', function () {
    config(['trypost.self_hosted' => false]);

    $plan = Plan::query()->where('slug', PlanSlug::Anjo)->firstOrFail();
    $plan->update(['workspace_limit' => 2]);
    $owner = User::factory()->create(['email' => 'ws-owner@example.com']);
    $member = User::factory()->create(['email' => 'ws-member@example.com']);
    $account = Account::factory()->create(['owner_id' => $owner->id, 'plan_id' => $plan->id]);
    $owner->update(['account_id' => $account->id]);

    $workspace = Workspace::factory()->create([
        'account_id' => $account->id,
        'user_id' => $owner->id,
        'name' => 'Main Brand',
    ]);
    $workspace->members()->attach($owner->id, ['is_admin' => true, 'requires_approval' => false]);
    $workspace->members()->attach($member->id, ['is_admin' => false, 'requires_approval' => true]);

    Invite::factory()->create([
        'account_id' => $account->id,
        'invited_by' => $owner->id,
        'email' => 'pending@example.com',
        'is_admin' => false,
        'requires_approval' => true,
        'workspaces' => [$workspace->id],
        'accepted_at' => null,
    ]);

    Invite::factory()->create([
        'account_id' => $account->id,
        'invited_by' => $owner->id,
        'email' => 'accepted@example.com',
        'workspaces' => [$workspace->id],
        'accepted_at' => now(),
    ]);

    $response = SupportServer::tool(InspectWorkspacesTool::class, ['account_id' => $account->id]);

    $response->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) use ($workspace) {
            $json->where('workspace_limit', 2)
                ->where('workspace_count', 1)
                ->where('can_create_workspace', true)
                ->where('workspaces.0.id', $workspace->id)
                ->where('workspaces.0.member_count', 2)
                ->has('pending_invites', 1)
                ->where('pending_invites.0.email', 'pending@example.com')
                ->etc();
        });
});

test('inspect-social-accounts-tool reports channel statuses and never leaks oauth tokens', function () {
    $owner = User::factory()->create();
    $account = Account::factory()->create(['owner_id' => $owner->id]);
    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $owner->id]);

    SocialAccount::factory()->create([
        'workspace_id' => $workspace->id,
        'platform' => Platform::X,
        'username' => 'aither_official',
        'access_token' => 'secret-x-access-token',
        'refresh_token' => 'secret-x-refresh-token',
        'status' => SocialAccountStatus::Connected,
        'last_verified_at' => now()->subHour(),
    ]);

    SocialAccount::factory()->create([
        'workspace_id' => $workspace->id,
        'platform' => Platform::LinkedIn,
        'username' => 'aither-li',
        'access_token' => 'secret-li-access-token',
        'refresh_token' => 'secret-li-refresh-token',
        'status' => SocialAccountStatus::TokenExpired,
        'token_expires_at' => now()->subDay(),
        'error_message' => 'OAuth token expired',
    ]);

    $response = SupportServer::tool(InspectSocialAccountsTool::class, ['account_id' => $account->id]);

    $response->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) {
            $json->where('summary.total', 2)
                ->where('summary.connected', 1)
                ->where('summary.token_expired', 1)
                ->where('summary.disconnected', 0)
                ->missing('social_accounts.0.access_token')
                ->missing('social_accounts.0.refresh_token')
                ->missing('social_accounts.1.access_token')
                ->missing('social_accounts.1.refresh_token')
                ->etc();
        });

    $response->assertDontSee('secret-x-access-token')
        ->assertDontSee('secret-x-refresh-token')
        ->assertDontSee('secret-li-access-token')
        ->assertDontSee('secret-li-refresh-token');
});

test('inspect-post-failures-tool returns failed, retrying, and scheduled posts with error context', function () {
    $owner = User::factory()->create();
    $account = Account::factory()->create(['owner_id' => $owner->id]);
    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $owner->id]);

    Post::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $owner->id,
        'platform' => Platform::X,
        'content_type' => ContentType::XPost,
        'status' => PostStatus::Failed,
        'publish_status' => PublishStatus::Failed,
        'error_message' => 'Rate limit exceeded',
        'error_context' => ['http_status' => 429, 'code' => 'rate_limited'],
    ]);

    Post::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $owner->id,
        'platform' => Platform::LinkedIn,
        'content_type' => ContentType::LinkedInPost,
        'status' => PostStatus::Publishing,
        'publish_status' => PublishStatus::Retrying,
        'retry_at' => now()->addMinutes(5),
    ]);

    Post::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $owner->id,
        'platform' => Platform::X,
        'content_type' => ContentType::XPost,
        'status' => PostStatus::Scheduled,
        'publish_status' => PublishStatus::Pending,
        'scheduled_at' => now()->addHour(),
    ]);

    Post::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $owner->id,
        'platform' => Platform::X,
        'content_type' => ContentType::XPost,
        'status' => PostStatus::Published,
        'publish_status' => PublishStatus::Published,
    ]);

    $response = SupportServer::tool(InspectPostFailuresTool::class, [
        'workspace_id' => $workspace->id,
        'limit' => 10,
    ]);

    $response->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) {
            $json->where('summary.failed', 1)
                ->where('summary.retrying', 1)
                ->where('summary.scheduled', 1)
                ->has('posts', 3)
                ->etc();
        });
});

test('inspect-integrations-tool returns webhooks, failed logs, api keys, and mcp oauth connections without leaking secrets', function () {
    $owner = User::factory()->create();
    $account = Account::factory()->create(['owner_id' => $owner->id]);
    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $owner->id]);

    $webhook = Webhook::factory()->create([
        'workspace_id' => $workspace->id,
        'endpoint' => 'https://hooks.customer.test/aither',
        'status' => WebhookStatus::Paused,
        'signing_secret' => 'whsec_super_secret_signing_key_12345',
        'consecutive_failures' => 5,
        'paused_at' => now()->subMinutes(10),
    ]);

    WebhookLog::factory()->create([
        'webhook_id' => $webhook->id,
        'event_type' => 'post.failed',
        'response_status' => 500,
        'response_body' => 'Internal server error with secret=topsecret',
        'attempts' => 3,
        'failed_at' => now()->subMinutes(10),
        'delivered_at' => null,
    ]);

    $personalClient = Client::create([
        'name' => 'Personal Access Client',
        'secret' => null,
        'redirect_uris' => [],
        'grant_types' => ['personal_access'],
        'revoked' => false,
    ]);

    $mcpClient = Client::create([
        'name' => 'Claude Desktop',
        'secret' => null,
        'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback'],
        'grant_types' => ['authorization_code', 'refresh_token'],
        'revoked' => false,
    ]);

    AccessToken::create([
        'id' => 'pat_token_id_1',
        'user_id' => $owner->id,
        'client_id' => $personalClient->id,
        'workspace_id' => $workspace->id,
        'name' => 'CI Publisher Key',
        'scopes' => ['posts:write'],
        'revoked' => false,
        'expires_at' => now()->addYear(),
    ]);

    AccessToken::create([
        'id' => 'mcp_token_id_1',
        'user_id' => $owner->id,
        'client_id' => $mcpClient->id,
        'workspace_id' => $workspace->id,
        'name' => 'Claude Session',
        'scopes' => ['mcp:use'],
        'revoked' => false,
        'expires_at' => now()->addDays(7),
    ]);

    $response = SupportServer::tool(InspectIntegrationsTool::class, ['account_id' => $account->id]);

    $response->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) {
            $json->where('webhooks.summary.total', 1)
                ->where('webhooks.summary.paused', 1)
                ->where('webhooks.summary.with_failures', 1)
                ->where('webhooks.items.0.consecutive_failures', 5)
                ->where('webhooks.recent_failed_logs.0.response_status', 500)
                ->where('webhooks.recent_failed_logs.0.attempts', 3)
                ->where('api_keys.active_count', 1)
                ->where('api_keys.items.0.name', 'CI Publisher Key')
                ->where('mcp_oauth_connections.connected_count', 1)
                ->where('mcp_oauth_connections.items.0.client_name', 'Claude Desktop')
                ->missing('webhooks.items.0.signing_secret')
                ->etc();
        });

    $response->assertDontSee('whsec_super_secret_signing_key_12345')
        ->assertDontSee('secret=topsecret');
});

test('account-health-summary-tool aggregates prioritized issues and recommended actions by email or account_id', function () {
    config(['trypost.self_hosted' => false]);

    $plan = Plan::query()->where('slug', PlanSlug::Anjo)->firstOrFail();
    $plan->update(['workspace_limit' => 1]);
    $owner = User::factory()->create([
        'email' => 'health.check@example.com',
        'locale' => Locale::PortugueseBrazil,
    ]);
    $account = Account::factory()->create([
        'owner_id' => $owner->id,
        'plan_id' => $plan->id,
        'stripe_id' => 'cus_health_1',
    ]);
    $owner->update(['account_id' => $account->id]);

    Subscription::create([
        'account_id' => $account->id,
        'type' => Account::SUBSCRIPTION_NAME,
        'stripe_id' => 'sub_past_due_1',
        'stripe_status' => 'past_due',
        'stripe_price' => $plan->stripe_monthly_price_id ?? 'price_anjo_monthly',
        'quantity' => 1,
    ]);

    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $owner->id]);

    SocialAccount::factory()->create([
        'workspace_id' => $workspace->id,
        'platform' => Platform::Instagram,
        'status' => SocialAccountStatus::TokenExpired,
        'error_message' => 'Token expired',
    ]);

    Post::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $owner->id,
        'platform' => Platform::Instagram,
        'content_type' => ContentType::InstagramFeed,
        'status' => PostStatus::Failed,
        'publish_status' => PublishStatus::Failed,
        'error_message' => 'OAuth error',
    ]);

    Webhook::factory()->create([
        'workspace_id' => $workspace->id,
        'status' => WebhookStatus::Paused,
        'consecutive_failures' => 4,
        'paused_at' => now(),
    ]);

    $response = SupportServer::tool(AccountHealthSummaryTool::class, ['email' => 'health.check@example.com']);

    $response->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) use ($account) {
            $json->where('account.id', $account->id)
                ->where('account.owner_locale', Locale::PortugueseBrazil->value)
                ->where('health_status', 'critical')
                ->where('billing.is_past_due', true)
                ->where('channels.token_expired', 1)
                ->where('publishing.failed_posts_last_7d', 1)
                ->where('integrations.paused_webhooks', 1)
                ->where('workspaces.quota_reached', true)
                ->where('issues.0.severity', 'critical')
                ->where('action_links.billing', route('app.billing.index'))
                ->where('action_links.channels', route('app.workspace.channels'))
                ->where('action_links.webhooks', route('app.webhooks.index'))
                ->where('action_links.workspaces', route('app.workspaces.index'))
                ->etc();
        });
});

test('get-action-links-tool returns full and topic-filtered deep-links', function () {
    $allResponse = SupportServer::tool(GetActionLinksTool::class);

    $allResponse->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) {
            $json->where('topic', 'all')
                ->where('action_links.billing', route('app.billing.index'))
                ->where('action_links.pricing', route('marketing.pricing'))
                ->where('action_links.welcome_plan', route('app.welcome.plan'))
                ->where('action_links.refund_request', route('app.settings.account.billing.refunds.index'))
                ->where('action_links.public_refund_request', route('marketing.refund-request.create'))
                ->where('action_links.channels', route('app.workspace.channels'))
                ->where('action_links.workspaces', route('app.workspaces.index'))
                ->where('action_links.webhooks', route('app.webhooks.index'))
                ->where('action_links.api_keys', route('app.api-keys.index'))
                ->where('action_links.calendar', route('app.calendar'))
                ->where('action_links.docs', route('docs'))
                ->where('action_links.status', route('marketing.status'));
        });

    $billingResponse = SupportServer::tool(GetActionLinksTool::class, ['topic' => 'billing']);

    $billingResponse->assertOk()
        ->assertStructuredContent([
            'topic' => 'billing',
            'action_links' => [
                'billing' => route('app.billing.index'),
                'pricing' => route('marketing.pricing'),
                'welcome_plan' => route('app.welcome.plan'),
                'refund_request' => route('app.settings.account.billing.refunds.index'),
                'public_refund_request' => route('marketing.refund-request.create'),
            ],
        ]);
});

test('inspect-invoices-and-refunds-tool and create-refund-request-tool inspect invoices and submit requests', function () {
    Mail::fake();

    $owner = User::factory()->create(['email' => 'mcp-refund@example.com']);
    $account = Account::factory()->create(['owner_id' => $owner->id]);
    $owner->update(['account_id' => $account->id]);

    $invoice = Invoice::factory()->inBrl(4900, 0.2)->create([
        'account_id' => $account->id,
        'stripe_id' => 'in_mcp_inspect_001',
        'card_brand' => 'visa',
        'paid_at' => now()->subDays(2),
    ]);

    $inspect = SupportServer::tool(InspectInvoicesAndRefundsTool::class, ['account_id' => $account->id]);

    $inspect->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) use ($account, $invoice) {
            $json->where('account_id', $account->id)
                ->where('auto_refund_policy.allow_auto_refund', false)
                ->where('invoices.0.stripe_id', $invoice->stripe_id)
                ->where('invoices.0.remaining_refundable_cents', 4900)
                ->where('invoices.0.eligible_for_auto_refund', false)
                ->has('refund_requests', 0)
                ->where('action_links.refund_request', route('app.settings.account.billing.refunds.index'))
                ->etc();
        });

    $created = SupportServer::tool(CreateRefundRequestTool::class, [
        'account_id' => $account->id,
        'stripe_invoice_id' => $invoice->stripe_id,
        'reason' => 'accidental_renewal',
        'details' => 'Customer asked in helpdesk chat.',
    ]);

    $created->assertOk()
        ->assertStructuredContent(function (AssertableJson $json) use ($invoice) {
            $json->where('status', RefundRequestStatus::Received->value)
                ->where('stripe_invoice_id', $invoice->stripe_id)
                ->where('source', RefundRequest::SOURCE_SUPPORT_MCP)
                ->where('action_links.refund_request', route('app.settings.account.billing.refunds.index'))
                ->etc();
        });

    // Duplicate blocked
    SupportServer::tool(CreateRefundRequestTool::class, [
        'account_id' => $account->id,
        'stripe_invoice_id' => $invoice->stripe_id,
        'reason' => 'duplicate_charge',
    ])->assertHasErrors();
});

test('issue-stripe-refund-tool enforces admin guardrails and executes idempotently when allowed', function () {
    Mail::fake();

    $owner = User::factory()->create(['email' => 'mcp-auto-refund@example.com']);
    $account = Account::factory()->create(['owner_id' => $owner->id]);
    $owner->update(['account_id' => $account->id]);

    $eligibleInvoice = Invoice::factory()->inBrl(4900, 0.2)->create([
        'account_id' => $account->id,
        'stripe_id' => 'in_mcp_auto_ok',
        'paid_at' => now()->subDays(2),
    ]);

    $oldInvoice = Invoice::factory()->inBrl(4900, 0.2)->create([
        'account_id' => $account->id,
        'stripe_id' => 'in_mcp_auto_old',
        'paid_at' => now()->subDays(12),
    ]);

    $expensiveInvoice = Invoice::factory()->inBrl(80000, 0.2)->create([
        'account_id' => $account->id,
        'stripe_id' => 'in_mcp_auto_cap',
        'paid_at' => now()->subDay(),
    ]);

    // 1. Disabled by default
    SupportServer::tool(IssueStripeRefundTool::class, [
        'account_id' => $account->id,
        'stripe_invoice_id' => $eligibleInvoice->stripe_id,
        'reason' => 'withdrawal_7_days',
    ])->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('refunded', false)
            ->where('refused_reason', 'auto_refund_disabled')
            ->where('recommended_tool', 'create-refund-request-tool')
            ->etc()
        );

    // Enable auto-refund guardrails (max 7 days, max 50000 cents)
    AppSetting::setValue(SupportMcpConfig::SETTING_KEY, [
        'enabled' => true,
        'allow_auto_refund' => true,
        'auto_refund_max_days' => 7,
        'auto_refund_max_cents' => 50000,
    ]);

    // 2. Exceeds window days
    SupportServer::tool(IssueStripeRefundTool::class, [
        'account_id' => $account->id,
        'stripe_invoice_id' => $oldInvoice->stripe_id,
        'reason' => 'accidental_renewal',
    ])->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('refunded', false)
            ->where('refused_reason', 'exceeds_window_days')
            ->etc()
        );

    // 3. Exceeds max amount
    SupportServer::tool(IssueStripeRefundTool::class, [
        'account_id' => $account->id,
        'stripe_invoice_id' => $expensiveInvoice->stripe_id,
        'reason' => 'accidental_renewal',
    ])->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('refunded', false)
            ->where('refused_reason', 'exceeds_max_amount')
            ->etc()
        );

    // 4. Mock Stripe and verify successful execution + idempotent retry
    $refundCalls = 0;
    $invoicesSvc = new class
    {
        /** @param array<string, mixed> $params */
        public function retrieve(string $id, array $params = []): array
        {
            return [
                'id' => $id,
                'payment_intent' => ['id' => 'pi_mcp_auto_001', 'disputed' => false],
                'charge' => ['id' => 'ch_mcp_auto_001', 'disputed' => false],
            ];
        }
    };
    $refundsSvc = new class($refundCalls)
    {
        public function __construct(public int &$calls) {}

        /**
         * @param  array<string, mixed>  $params
         * @param  array<string, mixed>  $opts
         * @return array<string, mixed>
         */
        public function create(array $params = [], array $opts = []): array
        {
            $this->calls++;

            return [
                'id' => 're_mcp_auto_777',
                'amount' => $params['amount'] ?? 4900,
                'payment_intent' => 'pi_mcp_auto_001',
            ];
        }
    };
    $fakeStripe = new class($invoicesSvc, $refundsSvc) extends StripeClient
    {
        public mixed $invoices;

        public mixed $refunds;

        public function __construct(mixed $invoices, mixed $refunds)
        {
            $this->invoices = $invoices;
            $this->refunds = $refunds;
        }
    };
    app()->instance(StripeClientFactory::class, new class($fakeStripe) extends StripeClientFactory
    {
        public function __construct(private StripeClient $client) {}

        public function isConfigured(): bool
        {
            return true;
        }

        public function make(): StripeClient
        {
            return $this->client;
        }
    });

    SupportServer::tool(IssueStripeRefundTool::class, [
        'account_id' => $account->id,
        'stripe_invoice_id' => $eligibleInvoice->stripe_id,
        'reason' => 'withdrawal_7_days',
    ])->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('refunded', true)
            ->where('idempotent', false)
            ->where('stripe_refund_id', 're_mcp_auto_777')
            ->where('amount_cents', 4900)
            ->etc()
        );

    // Retry must be idempotent and NOT hit Stripe again
    SupportServer::tool(IssueStripeRefundTool::class, [
        'account_id' => $account->id,
        'stripe_invoice_id' => $eligibleInvoice->stripe_id,
        'reason' => 'withdrawal_7_days',
    ])->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('refunded', true)
            ->where('idempotent', true)
            ->where('stripe_refund_id', 're_mcp_auto_777')
            ->etc()
        );

    expect($refundCalls)->toBe(1);
});

test('issue-stripe-refund-tool refuses invoices that were previously denied by a human admin', function () {
    AppSetting::setValue(SupportMcpConfig::SETTING_KEY, [
        'enabled' => true,
        'allow_auto_refund' => true,
        'auto_refund_max_days' => 7,
        'auto_refund_max_cents' => 50000,
    ]);

    $owner = User::factory()->create(['email' => 'denied-mcp@example.com']);
    $account = Account::factory()->create(['owner_id' => $owner->id]);
    $owner->update(['account_id' => $account->id]);

    $invoice = Invoice::factory()->inBrl(4900, 0.2)->create([
        'account_id' => $account->id,
        'stripe_id' => 'in_mcp_denied_001',
        'paid_at' => now()->subDays(2),
    ]);

    RefundRequest::factory()->create([
        'account_id' => $account->id,
        'invoice_id' => $invoice->id,
        'stripe_invoice_id' => $invoice->stripe_id,
        'amount_cents' => 4900,
        'status' => RefundRequestStatus::Denied,
        'decision_notes' => 'Denied after manual review.',
    ]);

    SupportServer::tool(InspectInvoicesAndRefundsTool::class, ['account_id' => $account->id])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('invoices.0.stripe_id', $invoice->stripe_id)
            ->where('invoices.0.eligible_for_auto_refund', false)
            ->etc()
        );

    SupportServer::tool(IssueStripeRefundTool::class, [
        'account_id' => $account->id,
        'stripe_invoice_id' => $invoice->stripe_id,
        'reason' => 'withdrawal_7_days',
    ])->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('refunded', false)
            ->where('refused_reason', 'previously_denied')
            ->etc()
        );
});
