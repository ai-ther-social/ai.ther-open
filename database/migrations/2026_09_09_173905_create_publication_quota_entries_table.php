<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('publication_quota_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('post_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('status');
            $table->timestamp('cycle_started_at');
            $table->timestamp('reserved_at');
            $table->timestamp('captured_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['post_id', 'kind', 'cycle_started_at'],
                'publication_quota_post_kind_cycle_unique',
            );
            $table->index(
                ['account_id', 'kind', 'cycle_started_at', 'status'],
                'publication_quota_usage_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('publication_quota_entries');
    }
};
