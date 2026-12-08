<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Support\Mcp\SupportActionLinks;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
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
#[Description('Get environment-aware clickable deep-links for customer support responses (billing, pricing, onboarding plan, channels, workspaces, webhooks, API keys, calendar, docs, and status), optionally filtered by topic.')]
class GetActionLinksTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'topic' => ['nullable', 'string', Rule::in(SupportActionLinks::TOPICS)],
        ]);

        $topic = (string) ($validated['topic'] ?? 'all');

        return Response::structured([
            'topic' => $topic,
            'action_links' => SupportActionLinks::forTopic($topic),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'topic' => $schema->string()
                ->enum(SupportActionLinks::TOPICS)
                ->description('Optional topic filter: billing, channels, workspaces, integrations, posts, or all (default).'),
        ];
    }
}
