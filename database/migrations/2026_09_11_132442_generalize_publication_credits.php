<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedInteger('monthly_publication_credits_limit')->default(50);
        });

        DB::table('plans')
            ->select(['id', 'monthly_x_posts_limit'])
            ->orderBy('id')
            ->each(function (object $plan): void {
                DB::table('plans')
                    ->where('id', $plan->id)
                    ->update([
                        'monthly_publication_credits_limit' => (int) $plan->monthly_x_posts_limit,
                    ]);
            });

        Schema::table('publication_quota_entries', function (Blueprint $table) {
            $table->foreignUuid('post_platform_id')->nullable()->constrained()->nullOnDelete();
            $table->string('platform')->nullable();
            $table->string('quota_key')->nullable();
            $table->unsignedSmallInteger('cost')->default(1);
        });

        DB::table('publication_quota_entries')
            ->where('kind', 'content')
            ->update([
                'quota_key' => 'content',
                'cost' => 1,
            ]);

        DB::table('publication_quota_entries')
            ->where('kind', 'x_post')
            ->orderBy('id')
            ->each(function (object $entry): void {
                $postPlatformId = DB::table('post_platforms')
                    ->where('post_id', $entry->post_id)
                    ->where('platform', 'x')
                    ->orderBy('id')
                    ->value('id');

                DB::table('publication_quota_entries')
                    ->where('id', $entry->id)
                    ->update([
                        'kind' => 'publication_credit',
                        'post_platform_id' => $postPlatformId,
                        'platform' => 'x',
                        'quota_key' => $postPlatformId
                            ? 'publication:'.$postPlatformId
                            : 'publication:legacy:'.$entry->id,
                        'cost' => 1,
                    ]);
            });

        // MySQL refuses to drop the only index backing a foreign key. The old
        // unique has `post_id` as its leftmost column, so give the FK a
        // standalone index before either unique is dropped.
        Schema::table('publication_quota_entries', function (Blueprint $table) {
            $table->index('post_id', 'publication_quota_post_id_index');
        });

        Schema::table('publication_quota_entries', function (Blueprint $table) {
            $table->dropUnique('publication_quota_post_kind_cycle_unique');
            $table->unique(
                ['post_id', 'quota_key', 'cycle_started_at'],
                'publication_quota_post_key_cycle_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The new shape allows one credit row per X destination, but the old
        // unique allowed one per post. Collapse extras before restoring it, or
        // the unique would reject the data (and MySQL would leave a partial
        // rollback because DDL commits implicitly).
        $this->collapseMultiplePublicationCredits();

        Schema::table('publication_quota_entries', function (Blueprint $table) {
            $table->dropUnique('publication_quota_post_key_cycle_unique');
        });

        DB::table('publication_quota_entries')
            ->where('kind', 'publication_credit')
            ->update(['kind' => 'x_post']);

        Schema::table('publication_quota_entries', function (Blueprint $table) {
            $table->unique(
                ['post_id', 'kind', 'cycle_started_at'],
                'publication_quota_post_kind_cycle_unique',
            );
            $table->dropIndex('publication_quota_post_id_index');
            $table->dropConstrainedForeignId('post_platform_id');
            $table->dropColumn(['platform', 'quota_key', 'cost']);
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('monthly_publication_credits_limit');
        });
    }

    private function collapseMultiplePublicationCredits(): void
    {
        $duplicates = DB::table('publication_quota_entries')
            ->select(['post_id', 'cycle_started_at'])
            ->where('kind', 'publication_credit')
            ->groupBy('post_id', 'cycle_started_at')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $keepId = DB::table('publication_quota_entries')
                ->where('post_id', $duplicate->post_id)
                ->where('cycle_started_at', $duplicate->cycle_started_at)
                ->where('kind', 'publication_credit')
                ->orderByRaw("CASE status WHEN 'captured' THEN 0 WHEN 'pending_confirmation' THEN 1 WHEN 'reserved' THEN 2 ELSE 3 END")
                ->orderBy('id')
                ->value('id');

            DB::table('publication_quota_entries')
                ->where('post_id', $duplicate->post_id)
                ->where('cycle_started_at', $duplicate->cycle_started_at)
                ->where('kind', 'publication_credit')
                ->where('id', '!=', $keepId)
                ->delete();
        }
    }
};
