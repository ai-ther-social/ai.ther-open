<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The upstream dropped `workspace_ai_usages` (2026_09_30_150428) when it
 * replaced AI credits with publication credits. The fork still bills AI
 * generation on that ledger — `App\Models\AiUsageLog`, `HasUsage::usage()` and
 * `BillingCycle` all read it — so the takeover keeps the table. Recreated
 * conditionally so installs that already ran the upstream drop get it back,
 * and a fresh install ends in the same shape.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workspace_ai_usages')) {
            return;
        }

        Schema::create('workspace_ai_usages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('account_id');
            $table->uuid('workspace_id');
            $table->uuid('user_id')->nullable();
            $table->uuid('post_id')->nullable();
            $table->string('type');
            $table->string('provider')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->unsignedInteger('credits')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $table->index(['account_id', 'created_at']);
            $table->index(['account_id', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        // Left in place: 2026_09_30_150428 owns the drop and recreates the
        // table on its own down(). Dropping it here would break that rollback.
    }
};
