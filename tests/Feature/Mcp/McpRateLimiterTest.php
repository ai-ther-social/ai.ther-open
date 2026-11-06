<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

test('MCP uses workspace, token, and IP rate-limit buckets in production', function () {
    app()->detectEnvironment(fn (): string => 'production');

    $workspace = Workspace::factory()->create();
    $user = User::factory()->create(['current_workspace_id' => $workspace->id]);
    $request = Request::create('/mcp/ai-ther', 'POST', server: [
        'REMOTE_ADDR' => '203.0.113.42',
        'HTTP_AUTHORIZATION' => 'Bearer secret-mcp-token',
    ]);
    $request->setUserResolver(fn () => $user);

    $limits = RateLimiter::limiter('mcp')($request);

    expect($limits)->toHaveCount(3)
        ->and($limits)->each->toBeInstanceOf(Limit::class)
        ->and($limits[0]->maxAttempts)->toBe(60)
        ->and($limits[0]->key)->toBe("mcp:workspace:{$workspace->id}")
        ->and($limits[1]->maxAttempts)->toBe(120)
        ->and($limits[1]->key)->toBe('mcp:token:'.hash('sha256', 'secret-mcp-token'))
        ->and($limits[2]->maxAttempts)->toBe(1200)
        ->and($limits[2]->key)->toBe('mcp:ip:203.0.113.42');
});

test('MCP falls back to the unbound workspace bucket without a workspace', function () {
    app()->detectEnvironment(fn (): string => 'production');

    $request = Request::create('/mcp/ai-ther', 'POST', server: [
        'REMOTE_ADDR' => '203.0.113.42',
    ]);

    $limits = RateLimiter::limiter('mcp')($request);

    expect($limits[0]->key)->toBe('mcp:workspace:unbound');
});

test('API uses the workspace bucket and falls back to IP', function () {
    app()->detectEnvironment(fn (): string => 'production');

    $workspace = Workspace::factory()->create();
    $user = User::factory()->create(['current_workspace_id' => $workspace->id]);
    $request = Request::create('/api/posts', 'GET', server: ['REMOTE_ADDR' => '203.0.113.7']);
    $request->setUserResolver(fn () => $user);

    $limit = RateLimiter::limiter('api')($request);

    expect($limit)->toBeInstanceOf(Limit::class)
        ->and($limit->maxAttempts)->toBe(60)
        ->and($limit->key)->toBe((string) $workspace->id);

    $guestRequest = Request::create('/api/posts', 'GET', server: ['REMOTE_ADDR' => '203.0.113.7']);
    $guestRequest->setUserResolver(fn () => null);

    expect(RateLimiter::limiter('api')($guestRequest)->key)->toBe('203.0.113.7');
});

test('both MCP endpoints use the dedicated MCP throttle', function (string $routeName): void {
    $route = app('router')->getRoutes()->getByName($routeName);

    expect($route)->not->toBeNull()
        ->and($route->gatherMiddleware())->toContain('throttle:mcp');
})->with([
    'ai.ther endpoint' => 'mcp.ai-ther',
    'legacy endpoint' => 'mcp.trypost',
]);
