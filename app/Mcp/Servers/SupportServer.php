<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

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
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('ai.ther Support MCP')]
#[Version('1.0.0')]
#[Instructions('Diagnostic and support workflow MCP server for ai.ther helpdesk and customer support agents. Start with lookup-customer-tool (by email, account_id, user_id, or stripe_id) or account-health-summary-tool (by account_id or email) to get an executive overview of billing readiness, channel health, publishing failures, webhooks, and workspace quotas. Drill down into specific issues with inspect-billing-tool, inspect-invoices-and-refunds-tool, inspect-workspaces-tool, inspect-social-accounts-tool, inspect-post-failures-tool, and inspect-integrations-tool. For refund requests, use create-refund-request-tool for human admin review or issue-stripe-refund-tool only when admin auto-refund guardrails allow it. Secrets, passwords, OAuth tokens, and webhook signing keys are always redacted. All timestamps are UTC ISO-8601.')]
class SupportServer extends Server
{
    protected array $tools = [
        LookupCustomerTool::class,
        InspectBillingTool::class,
        InspectInvoicesAndRefundsTool::class,
        InspectWorkspacesTool::class,
        InspectSocialAccountsTool::class,
        InspectPostFailuresTool::class,
        InspectIntegrationsTool::class,
        AccountHealthSummaryTool::class,
        GetActionLinksTool::class,
        CreateRefundRequestTool::class,
        IssueStripeRefundTool::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
