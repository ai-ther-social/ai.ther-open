<?php

declare(strict_types=1);

use App\Enums\Workspace\ContentLanguage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The upstream dropped the brand columns from `workspaces`
 * (2026_09_30_141929) when it rewrote the brand settings. The fork still reads
 * them: the AI prompts (`brand_description`, `content_language`), the image
 * pipeline (`brand_color`, `brand_font`, `image_style`) and the brand settings
 * screen all resolve them from the workspace. Recreated conditionally so
 * installs that already ran the drop get the shape back.
 */
return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'brand_website' => fn (Blueprint $table) => $table->string('brand_website')->nullable(),
            'brand_description' => fn (Blueprint $table) => $table->text('brand_description')->nullable(),
            'brand_voice_traits' => fn (Blueprint $table) => $table->json('brand_voice_traits')->nullable(),
            'brand_color' => fn (Blueprint $table) => $table->string('brand_color', 9)->nullable(),
            'background_color' => fn (Blueprint $table) => $table->string('background_color', 9)->nullable(),
            'text_color' => fn (Blueprint $table) => $table->string('text_color', 9)->nullable(),
            'brand_font' => fn (Blueprint $table) => $table->string('brand_font')->default('Inter'),
            'image_style' => fn (Blueprint $table) => $table->string('image_style')->default('cinematic'),
            'content_language' => fn (Blueprint $table) => $table->string('content_language', 10)->default(ContentLanguage::DEFAULT->value),
        ];

        $missing = array_filter(
            $columns,
            fn (string $column): bool => ! Schema::hasColumn('workspaces', $column),
            ARRAY_FILTER_USE_KEY,
        );

        if ($missing === []) {
            return;
        }

        Schema::table('workspaces', function (Blueprint $table) use ($missing): void {
            foreach ($missing as $add) {
                $add($table);
            }
        });
    }

    public function down(): void
    {
        // Left in place: 2026_09_30_141929 owns the drop and recreates the
        // columns on its own down().
    }
};
