<?php

declare(strict_types=1);

use App\Enums\Post\PublishStatus;
use App\Enums\Post\Status as PostStatus;
use App\Enums\SocialAccount\Platform;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Social\TikTokAnalytics;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id]);
    $this->account = SocialAccount::factory()->tiktok()->create([
        'workspace_id' => $this->workspace->id,
        'token_expires_at' => now()->addDays(1),
    ]);

    $this->service = new TikTokAnalytics;
    $this->api = config('trypost.platforms.tiktok.api');
});

function makeTikTokPost(SocialAccount $account, array $meta = []): Post
{
    return Post::factory()->forAccount($account)->published()->create([
        'content' => 'a caption we sent',
        'platform' => Platform::TikTok,
        'platform_post_id' => 'v_pub_123',
        'status' => PostStatus::Published,
        'publish_status' => PublishStatus::Published,
        'published_at' => now(),
        'meta' => $meta,
    ]);
}

test('per post metrics resolve a real video id and report the four counters', function () {
    $post = makeTikTokPost($this->account);

    Http::fake([
        $this->api.'/post/publish/status/fetch/' => Http::response([
            'data' => ['publicaly_available_post_id' => ['7300000000000000001']],
        ], 200),
        $this->api.'/video/query/*' => Http::response([
            'data' => ['videos' => [[
                'id' => '7300000000000000001',
                'view_count' => 1200,
                'like_count' => 80,
                'comment_count' => 9,
                'share_count' => 4,
            ]]],
        ], 200),
    ]);

    $metrics = $this->service->fetchPostMetrics($post);

    expect($metrics)->toHaveCount(4)
        ->and(array_column($metrics, 'value'))->toBe([1200, 80, 9, 4]);

    // The publish id is replaced by the real one so the next call is direct.
    expect($post->fresh()->platform_post_id)->toBe('7300000000000000001');
});

test('a post with no id is reported as unsupported instead of guessed', function () {
    $post = makeTikTokPost($this->account);
    $post->update(['platform_post_id' => null]);

    expect($this->service->fetchPostMetrics($post))
        ->toBe(['unsupported' => true, 'reason' => 'missing_post_id']);
});

test('a private post is never looked up on the recent list', function () {
    $post = makeTikTokPost($this->account, [
        'privacy_level' => 'SELF_ONLY',
    ]);

    Http::fake([
        $this->api.'/post/publish/status/fetch/' => Http::response([
            'data' => ['publicaly_available_post_id' => []],
        ], 200),
        $this->api.'/video/list/*' => Http::response([
            'data' => ['videos' => [[
                'id' => '7300000000000000001',
                'title' => 'a caption we sent',
                'create_time' => now()->getTimestamp(),
            ]], 'has_more' => false],
        ], 200),
    ]);

    expect($this->service->fetchPostMetrics($post))
        ->toBe(['unsupported' => true, 'reason' => 'missing_post_id']);

    // The list endpoint must not even be called for a private post.
    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/video/list/'));
});

test('an older video with the same caption is never claimed', function () {
    $post = makeTikTokPost($this->account);
    $post->update([
        'published_at' => now()->subDays(2),
    ]);

    Http::fake([
        $this->api.'/post/publish/status/fetch/' => Http::response([
            'data' => ['publicaly_available_post_id' => []],
        ], 200),
        $this->api.'/video/list/*' => Http::response([
            'data' => ['videos' => [[
                'id' => '7300000000000000001',
                'title' => 'a caption we sent',
                // Older than published_at minus the 24h clock slack, so the scan
                // must stop before it can claim an earlier post of ours.
                'create_time' => now()->subDays(5)->getTimestamp(),
            ]], 'has_more' => false],
        ], 200),
    ]);

    expect($this->service->fetchPostMetrics($post))
        ->toBe(['unsupported' => true, 'reason' => 'missing_post_id']);
});

test('an untitled video is never matched by the caption fallback', function () {
    $post = makeTikTokPost($this->account);

    Http::fake([
        $this->api.'/post/publish/status/fetch/' => Http::response([
            'data' => ['publicaly_available_post_id' => []],
        ], 200),
        $this->api.'/video/list/*' => Http::response([
            'data' => ['videos' => [[
                'id' => '7300000000000000001',
                'title' => '',
                'create_time' => now()->getTimestamp(),
            ]], 'has_more' => false],
        ], 200),
    ]);

    expect($this->service->fetchPostMetrics($post))
        ->toBe(['unsupported' => true, 'reason' => 'missing_post_id']);
});
