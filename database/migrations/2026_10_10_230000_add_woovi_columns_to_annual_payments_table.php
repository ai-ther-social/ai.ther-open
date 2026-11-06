<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('annual_payments', function (Blueprint $table) {
            $table->string('provider', 16)->default('stripe')->after('method');
            $table->string('woovi_correlation_id')->nullable()->unique()->after('stripe_payment_intent_id');
            $table->string('woovi_identifier', 64)->nullable()->after('woovi_correlation_id');
            $table->string('woovi_end_to_end_id', 64)->nullable()->after('woovi_identifier');
        });
    }

    public function down(): void
    {
        Schema::table('annual_payments', function (Blueprint $table) {
            $table->dropUnique(['woovi_correlation_id']);
            $table->dropColumn([
                'provider',
                'woovi_correlation_id',
                'woovi_identifier',
                'woovi_end_to_end_id',
            ]);
        });
    }
};
