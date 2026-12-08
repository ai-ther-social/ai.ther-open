<?php

declare(strict_types=1);

namespace App\Support\Mcp;

final class SupportActionLinks
{
    /**
     * @var list<string>
     */
    public const array TOPICS = [
        'all',
        'billing',
        'channels',
        'workspaces',
        'integrations',
        'posts',
    ];

    /**
     * @return array<string, string>
     */
    public static function forTopic(string $topic = 'all'): array
    {
        return match ($topic) {
            'billing' => [
                'billing' => route('app.billing.index'),
                'pricing' => route('app.billing.index'),
                'welcome_plan' => route('app.welcome.plan'),
                'refund_request' => route('app.settings.account.billing.refunds.index'),
                'public_refund_request' => route('marketing.refund-request.create'),
            ],
            'channels' => [
                'channels' => route('app.workspace.channels'),
            ],
            'workspaces' => [
                'workspaces' => route('app.workspaces.index'),
                'billing' => route('app.billing.index'),
            ],
            'integrations' => [
                'webhooks' => route('app.webhooks.index'),
                'api_keys' => route('app.api-keys.index'),
                'docs' => route('docs'),
            ],
            'posts' => [
                'calendar' => route('app.calendar'),
                'channels' => route('app.workspace.channels'),
                'status' => route('marketing.status'),
            ],
            default => self::all(),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            'billing' => route('app.billing.index'),
            'pricing' => route('app.billing.index'),
            'welcome_plan' => route('app.welcome.plan'),
            'refund_request' => route('app.settings.account.billing.refunds.index'),
            'public_refund_request' => route('marketing.refund-request.create'),
            'channels' => route('app.workspace.channels'),
            'workspaces' => route('app.workspaces.index'),
            'webhooks' => route('app.webhooks.index'),
            'api_keys' => route('app.api-keys.index'),
            'calendar' => route('app.calendar'),
            'docs' => route('docs'),
            'status' => route('marketing.status'),
        ];
    }
}
