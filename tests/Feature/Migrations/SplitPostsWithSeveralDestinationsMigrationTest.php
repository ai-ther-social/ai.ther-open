<?php

declare(strict_types=1);

use App\Enums\Post\Status as PostStatus;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\Workspace;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The fork's bridge between one post with several destinations and the
 * upstream's one post per destination. The rehearsal below is the shape the
 * production copy has: 63 posts holding 280 destinations between them, with
 * the ledger, the media, the labels and the notes the fork attached to them.
 */
beforeEach(function () {
    $this->split = require database_path('migrations/2026_10_08_222939_split_posts_with_several_destinations.php');
    $this->prepare = require database_path('migrations/2026_10_08_222940_prepare_post_platforms_for_merge_into_posts.php');
    $this->backfill = require database_path('migrations/2026_10_08_222943_backfill_posts_from_post_platforms.php');
    $this->drop = require database_path('migrations/2026_10_08_222944_drop_post_platforms_table.php');

    if (! Schema::hasTable('post_platforms')) {
        Schema::create('post_platforms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('post_id');
            $table->uuid('social_account_id')->nullable();
            $table->string('platform');
            $table->string('platform_name')->nullable();
            $table->string('platform_username')->nullable();
            $table->string('platform_avatar')->nullable();
            $table->string('content_type');
            $table->string('status')->default('pending');
            $table->string('platform_post_id')->nullable();
            $table->boolean('enabled')->default(false);
            $table->text('platform_url')->nullable();
            $table->text('error_message')->nullable();
            $table->json('error_context')->nullable();
            $table->timestamp('connection_warning_sent_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_reconciled_at')->nullable();
            $table->json('meta')->nullable();
            $table->json('thread_reply_ids')->nullable();
            $table->boolean('scheduled_before_media_checks')->default(false);
            $table->timestamp('retry_at')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasColumn('analytics_publications', 'post_platform_id')) {
        Schema::table('analytics_publications', function (Blueprint $table): void {
            $table->uuid('post_platform_id')->nullable()->unique();
            $table->foreign('post_platform_id')->references('id')->on('post_platforms')->nullOnDelete();
        });
    }

    if (! Schema::hasColumn('publication_quota_entries', 'post_platform_id')) {
        Schema::table('publication_quota_entries', function (Blueprint $table): void {
            $table->uuid('post_platform_id')->nullable();
            $table->foreign('post_platform_id')->references('id')->on('post_platforms')->nullOnDelete();
        });
    }

    if (! DB::getPdo()->inTransaction()) {
        DB::getPdo()->beginTransaction();
    }
});

afterEach(function () {
    foreach ([
        'analytics_publications' => 'post_platform_id',
        'publication_quota_entries' => 'post_platform_id',
    ] as $table => $column) {
        if (Schema::hasColumn($table, $column)) {
            Schema::table($table, function (Blueprint $blueprint) use ($column, $table): void {
                $blueprint->dropForeign([$column]);

                if ($column === 'post_platform_id' && $table === 'analytics_publications') {
                    $blueprint->dropUnique([$column]);
                }

                $blueprint->dropColumn($column);
            });
        }
    }

    Schema::dropIfExists('post_platforms');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function splitTarget(string $postId, string $accountId, array $attributes = []): string
{
    $id = (string) Str::uuid7();

    DB::table('post_platforms')->insert([
        'id' => $id,
        'post_id' => $postId,
        'social_account_id' => $accountId,
        'platform' => 'linkedin',
        'content_type' => 'linkedin_post',
        'status' => 'pending',
        'enabled' => true,
        'meta' => json_encode([]),
        'created_at' => now(),
        'updated_at' => now(),
        ...$attributes,
    ]);

    return $id;
}

/**
 * The production shape: 63 posts, 280 destinations, a mix of drafts,
 * scheduled posts, published history and a failure, all on real channels of
 * the same workspace.
 */
function seedProductionShape(): array
{
    $workspace = Workspace::factory()->create();
    $accounts = collect(range(1, 6))->map(fn (int $n): SocialAccount => SocialAccount::factory()->create([
        'workspace_id' => $workspace->id,
        'platform' => ['linkedin', 'x', 'instagram', 'facebook', 'threads', 'pinterest'][$n - 1],
        'platform_user_id' => "account-{$n}",
    ]));

    $scheduledAt = now()->addDay()->startOfSecond();
    $posts = [];

    for ($n = 1; $n <= 63; $n++) {
        $status = match (true) {
            $n % 11 === 0 => PostStatus::Draft,
            $n % 7 === 0 => PostStatus::Published,
            $n % 13 === 0 => PostStatus::Failed,
            default => PostStatus::Scheduled,
        };

        $post = Post::factory()->create([
            'workspace_id' => $workspace->id,
            'status' => $status,
            'content' => "Post {$n}",
            'scheduled_at' => $status === PostStatus::Scheduled ? $scheduledAt : null,
            'published_at' => $status === PostStatus::Published ? now()->subHour() : null,
        ]);

        $targets = [];

        // 280 destinations over 63 posts: the first 28 carry five, the rest four.
        $destinationCount = $n <= 28 ? 5 : 4;

        foreach ($accounts->take($destinationCount)->values() as $index => $account) {
            $targetStatus = match ($status) {
                PostStatus::Published => 'published',
                PostStatus::Failed => 'failed',
                PostStatus::Draft => 'pending',
                default => 'pending',
            };

            $targets[] = splitTarget($post->id, $account->id, [
                'platform' => $account->platform->value,
                'status' => $targetStatus,
                'platform_post_id' => $targetStatus === 'published' ? "remote-{$n}-{$index}" : null,
                'platform_url' => $targetStatus === 'published' ? "https://example.com/{$n}/{$index}" : null,
                'published_at' => $targetStatus === 'published' ? now()->subHour()->startOfSecond() : null,
                'error_message' => $targetStatus === 'failed' ? 'Rate limited' : null,
                'error_context' => $targetStatus === 'failed' ? json_encode(['category' => 'rate_limit']) : null,
            ]);
        }

        $posts[$post->id] = $targets;
    }

    return ['workspace' => $workspace, 'accounts' => $accounts, 'posts' => $posts];
}

test('the rehearsal splits 280 destinations into 280 single-destination posts', function () {
    ['posts' => $posts] = seedProductionShape();

    $before = DB::table('post_platforms')->count();
    expect($before)->toBe(280)
        ->and(count($posts))->toBe(63);

    $this->split->up();

    // Every destination survives the split on a post of its own, and the
    // original post keeps one of them.
    expect(DB::table('post_platforms')->count())->toBe(280)
        ->and(DB::table('posts')->count())->toBe(280)
        ->and(DB::table('post_platforms')->distinct()->count('post_id'))->toBe(280);
});

test('the rehearsal keeps the schedule, the result and the timestamps of every destination', function () {
    ['posts' => $posts] = seedProductionShape();

    $published = DB::table('post_platforms')->where('status', 'published')->get();
    $failed = DB::table('post_platforms')->where('status', 'failed')->get();
    $scheduled = DB::table('post_platforms')->where('status', 'pending')->get();

    $this->split->up();
    $this->prepare->up();
    $this->backfill->up();

    foreach ($published as $target) {
        $ownerId = DB::table('post_platforms')->where('id', $target->id)->value('post_id');
        $post = DB::table('posts')->where('id', $ownerId)->first();

        expect($post->status)->toBe('published')
            ->and($post->platform_post_id)->toBe($target->platform_post_id)
            ->and($post->platform_url)->toBe($target->platform_url)
            ->and($post->social_account_id)->toBe($target->social_account_id);
    }

    foreach ($failed as $target) {
        $ownerId = DB::table('post_platforms')->where('id', $target->id)->value('post_id');
        $post = DB::table('posts')->where('id', $ownerId)->first();

        expect($post->status)->toBe('failed')
            ->and($post->error_message)->toBe($target->error_message);
    }

    foreach ($scheduled as $target) {
        $ownerId = DB::table('post_platforms')->where('id', $target->id)->value('post_id');
        $post = DB::table('posts')->where('id', $ownerId)->first();

        expect($post->status)->toBeIn(['scheduled', 'draft']);

        if ($post->status === 'scheduled') {
            expect($post->scheduled_at)->not->toBeNull();
        }
    }
});

test('the rehearsal drags the quota ledger with its destination', function () {
    ['workspace' => $workspace, 'posts' => $posts] = seedProductionShape();

    $account = $workspace->account;
    $targetId = DB::table('post_platforms')->orderBy('id')->value('id');
    $originalPostId = DB::table('post_platforms')->where('id', $targetId)->value('post_id');

    DB::table('publication_quota_entries')->insert([
        'id' => (string) Str::uuid7(),
        'account_id' => $account->id,
        'post_id' => $originalPostId,
        'post_platform_id' => $targetId,
        'kind' => 'publication_credit',
        'platform' => 'x',
        'quota_key' => 'publication:'.$targetId,
        'cost' => 1,
        'status' => 'captured',
        'cycle_started_at' => now()->startOfMonth(),
        'reserved_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->split->up();

    $entry = DB::table('publication_quota_entries')->where('post_platform_id', $targetId)->first();
    $owner = DB::table('post_platforms')->where('id', $targetId)->value('post_id');

    expect($entry->post_id)->toBe($owner);
});

test('the rehearsal keeps the media, the labels and the notes of a split post', function () {
    $workspace = Workspace::factory()->create();
    $account = SocialAccount::factory()->create(['workspace_id' => $workspace->id]);
    $post = Post::factory()->create([
        'workspace_id' => $workspace->id,
        'status' => PostStatus::Scheduled,
        'media' => [['id' => '11111111-1111-4111-8111-111111111111', 'path' => 'medias/a.jpg', 'url' => 'https://example.com/a.jpg']],
    ]);

    DB::table('medias')->insert([
        'id' => '11111111-1111-4111-8111-111111111111',
        'post_id' => $post->id,
        'workspace_id' => $workspace->id,
        'collection' => 'default',
        'type' => 'image',
        'path' => 'medias/a.jpg',
        'original_filename' => 'a.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 10,
        'order' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $label = (string) Str::uuid7();
    DB::table('workspace_labels')->insert([
        'id' => $label,
        'workspace_id' => $workspace->id,
        'name' => 'Launch',
        'color' => '#ff0000',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('post_workspace_label')->insert(['post_id' => $post->id, 'workspace_label_id' => $label]);

    DB::table('post_notes')->insert([
        'id' => (string) Str::uuid7(),
        'post_id' => $post->id,
        'user_id' => null,
        'body' => 'Check the copy',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    splitTarget($post->id, $account->id);
    $second = splitTarget($post->id, $account->id);

    $this->split->up();

    $cloneId = DB::table('post_platforms')->where('id', $second)->value('post_id');

    expect($cloneId)->not->toBe($post->id)
        ->and(DB::table('post_workspace_label')->where('post_id', $cloneId)->count())->toBe(1)
        ->and(DB::table('post_notes')->where('post_id', $cloneId)->count())->toBe(1);

    $clone = Post::query()->findOrFail($cloneId);
    $mediaIds = collect($clone->media)->pluck('id')->all();

    expect($mediaIds)->toHaveCount(1)
        ->and(DB::table('medias')->where('id', $mediaIds[0])->value('post_id'))->toBe($cloneId)
        ->and(DB::table('medias')->where('id', $mediaIds[0])->value('path'))->toBe('medias/a.jpg');
});

test('the rehearsal leaves the whole chain runnable: split, prepare, backfill, drop', function () {
    seedProductionShape();

    $this->split->up();
    $this->prepare->up();
    $this->backfill->up();
    $this->drop->up();

    expect(Schema::hasTable('post_platforms'))->toBeFalse()
        ->and(DB::table('posts')->count())->toBe(280)
        ->and(DB::table('posts')->whereNotNull('platform')->count())->toBe(280)
        ->and(DB::table('posts')->whereNull('social_account_id')->count())->toBe(0);
});

test('the split is a no-op when it runs again', function () {
    seedProductionShape();

    $this->split->up();
    $posts = DB::table('posts')->count();
    $targets = DB::table('post_platforms')->count();

    $this->split->up();

    expect(DB::table('posts')->count())->toBe($posts)
        ->and(DB::table('post_platforms')->count())->toBe($targets);
});

test('the split is a no-op when the table is already gone', function () {
    // The rehearsal's own foreign keys would block the drop; on a real install
    // 222944 removes them before dropping the table.
    foreach (['analytics_publications', 'publication_quota_entries'] as $table) {
        Schema::table($table, function (Blueprint $blueprint) use ($table): void {
            $blueprint->dropForeign(['post_platform_id']);

            if ($table === 'analytics_publications') {
                $blueprint->dropUnique(['post_platform_id']);
            }

            $blueprint->dropColumn('post_platform_id');
        });
    }

    Schema::dropIfExists('post_platforms');

    $this->split->up();

    expect(Schema::hasTable('post_platforms'))->toBeFalse();
});
