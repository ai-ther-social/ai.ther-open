<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/*
 * The upstream owns the app's URL space: `/welcome`, `/subscribe`,
 * `/schedule/calendar`, `/settings/*`, … keep the paths its emails, docs and
 * marketing links point at. Only the fork's own additions (the activation
 * screen, the automations module and the usage page) live under `/app`.
 */
test('fork-only app routes live under the app prefix', function (string $routeName): void {
    expect(route($routeName, absolute: false))->toStartWith('/app/');
})->with([
    'app.onboarding',
    'app.onboarding.mcp.skip',
    'app.onboarding.complete',
    'app.automations.index',
    'app.usage.index',
]);

test('no two app routes share a uri and method', function (): void {
    $uris = collect(Route::getRoutes()->getRoutesByName())
        ->filter(fn ($route, string $name): bool => Str::startsWith($name, 'app.'))
        ->map(fn ($route): string => $route->methods()[0].' '.$route->uri())
        ->duplicates()
        ->values()
        ->all();

    expect($uris)->toBe([]);
});

test('every app route is either upstream-owned or under the app prefix', function (): void {
    // The upstream surfaces that intentionally live at the root. A new
    // fork-only route that forgets the `/app` prefix fails here.
    $upstreamRootSurfaces = [
        'accounts', 'billing', 'changelog', 'channels', 'connect', 'create',
        'discord', 'favicon', 'insights', 'instagram', 'integrations',
        'invites', 'media', 'pinterest', 'posts', 'presence',
        'referral-source', 'repurposes', 'schedule', 'settings', 'subscribe',
        'welcome', 'workspaces',
    ];

    $routesOutside = collect(Route::getRoutes()->getRoutesByName())
        ->filter(fn ($route, string $name): bool => Str::startsWith($name, 'app.'))
        ->reject(fn ($route): bool => $route->uri() === 'app' || Str::startsWith($route->uri(), 'app/'))
        ->reject(fn ($route): bool => in_array(Str::before($route->uri(), '/'), $upstreamRootSurfaces, true))
        ->keys()
        ->values()
        ->all();

    expect($routesOutside)->toBe([]);
});

test('social OAuth callback paths remain unchanged', function (string $routeName, string $path): void {
    expect(route($routeName, absolute: false))->toBe($path);
})->with([
    'LinkedIn' => ['app.social.linkedin.callback', '/accounts/linkedin/callback'],
    'X' => ['app.social.x.callback', '/accounts/x/callback'],
    'TikTok' => ['app.social.tiktok.callback', '/accounts/tiktok/callback'],
    'YouTube' => ['app.social.youtube.callback', '/accounts/youtube/callback'],
    'Facebook' => ['app.social.facebook.callback', '/accounts/facebook/callback'],
    'Instagram' => ['app.social.instagram.callback', '/accounts/instagram/callback'],
    'Instagram via Facebook' => ['app.social.instagram-facebook.callback', '/accounts/instagram-facebook/callback'],
    'Threads' => ['app.social.threads.callback', '/accounts/threads/callback'],
    'Pinterest' => ['app.social.pinterest.callback', '/accounts/pinterest/callback'],
    'Mastodon' => ['app.social.mastodon.callback', '/accounts/mastodon/callback'],
    'Discord' => ['app.social.discord.callback', '/accounts/discord/callback'],
]);

test('API and MCP paths remain unchanged', function (string $routeName, string $path): void {
    expect(route($routeName, absolute: false))->toBe($path);
})->with([
    'REST API' => ['api.posts.index', '/api/posts'],
    'MCP' => ['mcp.ai-ther', '/mcp/ai-ther'],
    'Threads deauthorization' => ['meta.threads.deauthorize', '/api/meta/threads/deauthorize'],
]);

test('guests visiting the app entry point are redirected to login', function (): void {
    $this->get('/app')->assertRedirect(route('login'));
});

test('authenticated users visiting the app entry point are redirected to the calendar', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/app')
        ->assertRedirect(route('app.calendar'));
});
