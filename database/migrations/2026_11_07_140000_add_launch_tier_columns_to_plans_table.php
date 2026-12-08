<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->unsignedInteger('monthly_price_cents')->default(0)->after('stripe_yearly_price_id');
            $table->unsignedInteger('annual_price_cents')->nullable()->after('monthly_price_cents');
            $table->decimal('annual_discount_percent', 5, 2)->default(16.67)->after('annual_price_cents');
            $table->boolean('is_recommended')->default(false)->after('annual_discount_percent');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn([
                'monthly_price_cents',
                'annual_price_cents',
                'annual_discount_percent',
                'is_recommended',
            ]);
        });
    }
};
