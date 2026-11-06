<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `oauth_clients` was created with `nullableMorphs('owner')`, which types
     * `owner_id` as a big integer. Users are UUID-keyed, so deleting a user (or
     * purging their access artifacts) casts a UUID into a bigint and PostgreSQL
     * rejects the statement. Every other Passport table already uses `uuid`.
     *
     * The column is retyped in place rather than dropped and re-added. Existing
     * values are all NULL in practice — a UUID could never have been written to
     * a bigint column — so both directions stop before DDL if an install somehow
     * holds an owned client. The real `text` casts remain as a final safeguard.
     */
    public function up(): void
    {
        $this->assertOwnerIdsAreNull();

        // `USING owner_id::text::uuid` is a real cast, not `USING NULL`: a
        // legacy bigint value is incompatible and aborts the migration instead
        // of being silently zeroed. NULL values pass through untouched.
        match ($this->driver()) {
            'pgsql' => DB::statement('ALTER TABLE oauth_clients ALTER COLUMN owner_id TYPE uuid USING owner_id::text::uuid'),
            'mysql', 'mariadb' => DB::statement('ALTER TABLE oauth_clients MODIFY owner_id CHAR(36) NULL'),
            default => throw new RuntimeException(
                'Unsupported database driver for oauth_clients.owner_id retype: '.$this->driver(),
            ),
        };
    }

    public function down(): void
    {
        $this->assertOwnerIdsAreNull();

        // Keep the real reverse cast rather than nulling values, even though the
        // preflight above requires the column to contain only NULL values.
        match ($this->driver()) {
            'pgsql' => DB::statement('ALTER TABLE oauth_clients ALTER COLUMN owner_id TYPE bigint USING owner_id::text::bigint'),
            'mysql', 'mariadb' => DB::statement('ALTER TABLE oauth_clients MODIFY owner_id BIGINT UNSIGNED NULL'),
            default => throw new RuntimeException(
                'Unsupported database driver for oauth_clients.owner_id retype: '.$this->driver(),
            ),
        };
    }

    private function assertOwnerIdsAreNull(): void
    {
        if (DB::table('oauth_clients')->whereNotNull('owner_id')->exists()) {
            throw new RuntimeException(
                'oauth_clients.owner_id must contain only NULL values before it can be retyped.',
            );
        }
    }

    private function driver(): string
    {
        return Schema::getConnection()->getDriverName();
    }
};
