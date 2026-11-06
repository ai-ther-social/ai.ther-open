<?php

declare(strict_types=1);

use App\Mcp\Servers\TryPostServer;
use Laravel\Mcp\Server\Attributes\Icon;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;

it('exposes the ai.ther logo as the mcp server icon', function () {
    $icons = (new ReflectionClass(TryPostServer::class))->getAttributes(Icon::class);

    expect($icons)->toHaveCount(1);

    $icon = $icons[0]->newInstance();

    expect($icon->src)->toBe('images/aither/icon.svg')
        ->and($icon->mimeType)->toBe('image/svg+xml')
        ->and($icon->theme)->toBeNull();
});

it('identifies the MCP server as ai.ther', function () {
    $reflection = new ReflectionClass(TryPostServer::class);
    $name = $reflection->getAttributes(Name::class)[0]->newInstance();
    $instructions = $reflection->getAttributes(Instructions::class)[0]->newInstance();

    expect($name->value)->toBe('ai.ther')
        ->and($instructions->value)->toStartWith('ai.ther is a social media planning');
});

it('keeps the legacy MCP endpoint available alongside ai.ther', function () {
    expect(route('mcp.ai-ther'))->toEndWith('/mcp/ai-ther')
        ->and(route('mcp.trypost'))->toEndWith('/mcp/trypost');
});
