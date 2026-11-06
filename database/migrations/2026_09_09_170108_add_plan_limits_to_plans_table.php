<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // `workspace_limit` also arrives through 2026_09_08_173316 (upstream). Each
        // column is guarded so the migration stays idempotent whichever of the two
        // ran first — Phase 3 decides which one survives.
        //
        // `monthly_credits_limit` is the fork's AI-credit budget. The upstream
        // dropped it (2026_09_08_173445) when it replaced AI credits with
        // publication credits; the fork still bills on it (BillingCycle,
        // HasUsage, PlanSeeder), so this later migration puts it back.
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'launch_coupon_id')) {
            }

            if (! Schema::hasColumn('plans', 'monthly_price_cents')) {
                $table->unsignedInteger('monthly_price_cents')->default(3900)->after('stripe_yearly_price_id');
            }

            if (! Schema::hasColumn('plans', 'workspace_limit')) {
                $table->unsignedInteger('workspace_limit')->default(1)->after('monthly_price_cents');
            }

            if (! Schema::hasColumn('plans', 'editor_limit')) {
                $table->unsignedInteger('editor_limit')->default(2)->after('workspace_limit');
            }

            if (! Schema::hasColumn('plans', 'viewer_limit')) {
                $table->unsignedInteger('viewer_limit')->nullable()->after('editor_limit');
            }

            if (! Schema::hasColumn('plans', 'monthly_content_limit')) {
                $table->unsignedInteger('monthly_content_limit')->default(150)->after('viewer_limit');
            }

            if (! Schema::hasColumn('plans', 'monthly_credits_limit')) {
                $table->unsignedInteger('monthly_credits_limit')->default(2500)->after('monthly_content_limit');
            }

            if (! Schema::hasColumn('plans', 'monthly_x_posts_limit')) {
                $table->unsignedInteger('monthly_x_posts_limit')->default(50)->after('monthly_credits_limit');
            }

            if (! Schema::hasColumn('plans', 'is_recommended')) {
                $table->boolean('is_recommended')->default(false)->after('monthly_x_posts_limit');
            }
        });

        $now = now();
        $existingAnjoId = DB::table('plans')->where('slug', 'anjo')->value('id');

        if (! $existingAnjoId) {
            $legacyPlan = DB::table('plans')->where('slug', 'workspace')->first();

            if ($legacyPlan) {
                $attributes = array_filter([
                    'slug' => 'anjo',
                    'name' => 'Anjo',
                    'monthly_price_cents' => 3900,
                    'workspace_limit' => 1,
                    'editor_limit' => 2,
                    'viewer_limit' => null,
                    'monthly_content_limit' => 150,
                    'monthly_credits_limit' => 2500,
                    'monthly_x_posts_limit' => 50,
                    'is_recommended' => false,
                    'sort' => 1,
                    'is_archived' => false,
                    'updated_at' => $now,
                ], fn (string $column): bool => Schema::hasColumn('plans', $column), ARRAY_FILTER_USE_KEY);

                DB::table('plans')->where('id', $legacyPlan->id)->update($attributes);
            } else {
                DB::table('plans')->insert($this->planAttributes(
                    slug: 'anjo',
                    name: 'Anjo',
                    price: 3900,
                    workspaces: 1,
                    editors: 2,
                    content: 150,
                    credits: 2500,
                    xPosts: 50,
                    recommended: false,
                    sort: 1,
                    now: $now,
                ));
            }
        }

        foreach ([
            ['querubim', 'Querubim', 8900, 3, 5, 600, 6000, 150, true, 2],
            ['serafim', 'Serafim', 17900, 10, 15, 1500, 10000, 300, false, 3],
        ] as [$slug, $name, $price, $workspaces, $editors, $content, $credits, $xPosts, $recommended, $sort]) {
            if (! DB::table('plans')->where('slug', $slug)->exists()) {
                DB::table('plans')->insert($this->planAttributes(
                    $slug,
                    $name,
                    $price,
                    $workspaces,
                    $editors,
                    $content,
                    $credits,
                    $xPosts,
                    $recommended,
                    $sort,
                    $now,
                ));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('plans')->whereIn('slug', ['querubim', 'serafim'])->delete();
        DB::table('plans')->where('slug', 'anjo')->update([
            'slug' => 'workspace',
            'name' => 'Workspace',
            'sort' => 1,
            'updated_at' => now(),
        ]);

        $columns = array_values(array_filter([
            'monthly_price_cents',
            'workspace_limit',
            'editor_limit',
            'viewer_limit',
            'monthly_content_limit',
            'monthly_credits_limit',
            'monthly_x_posts_limit',
            'is_recommended',
        ], fn (string $column): bool => Schema::hasColumn('plans', $column)));

        if ($columns !== []) {
            Schema::table('plans', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function planAttributes(
        string $slug,
        string $name,
        int $price,
        int $workspaces,
        int $editors,
        int $content,
        int $credits,
        int $xPosts,
        bool $recommended,
        int $sort,
        mixed $now,
    ): array {
        $attributes = [
            'id' => (string) Str::uuid(),
            'slug' => $slug,
            'name' => $name,
            'stripe_monthly_price_id' => null,
            'stripe_yearly_price_id' => null,
            'monthly_price_cents' => $price,
            'workspace_limit' => $workspaces,
            'editor_limit' => $editors,
            'viewer_limit' => null,
            'monthly_content_limit' => $content,
            'monthly_credits_limit' => $credits,
            'monthly_x_posts_limit' => $xPosts,
            'is_recommended' => $recommended,
            'sort' => $sort,
            'is_archived' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        // The upstream drops legacy columns before this migration runs (and a
        // later upstream migration may drop more). Only send what the table
        // actually has.
        return array_filter(
            $attributes,
            fn (string $column): bool => Schema::hasColumn('plans', $column),
            ARRAY_FILTER_USE_KEY,
        );
    }
};
