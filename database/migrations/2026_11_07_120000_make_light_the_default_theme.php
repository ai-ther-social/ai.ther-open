<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_default_backfill', function (Blueprint $table): void {
            $table->uuid('user_id')->primary();
        });

        DB::table('users')->where('theme', 'system')->select('id')->orderBy('id')
            ->chunk(500, function ($users): void {
                DB::table('theme_default_backfill')->insert(
                    $users->map(fn ($user): array => ['user_id' => $user->id])->all(),
                );
            });

        DB::table('users')->where('theme', 'system')->update(['theme' => 'light']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('theme', 16)->default('light')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('theme', 16)->default('system')->change();
        });

        DB::table('users')
            ->whereIn('id', DB::table('theme_default_backfill')->select('user_id'))
            ->where('theme', 'light')
            ->update(['theme' => 'system']);

        Schema::dropIfExists('theme_default_backfill');
    }
};
