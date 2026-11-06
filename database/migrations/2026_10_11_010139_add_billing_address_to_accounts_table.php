<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No `after()` anchor: `billing_email` was dropped by
        // 2026_10_06_230924, and MySQL rejects an unknown anchor while
        // PostgreSQL silently ignores it.
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('billing_zipcode', 9)->nullable();
            $table->string('billing_street')->nullable()->after('billing_zipcode');
            $table->string('billing_number', 20)->nullable()->after('billing_street');
            $table->string('billing_complement')->nullable()->after('billing_number');
            $table->string('billing_neighborhood')->nullable()->after('billing_complement');
            $table->string('billing_city')->nullable()->after('billing_neighborhood');
            $table->string('billing_state', 2)->nullable()->after('billing_city');
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn([
                'billing_zipcode',
                'billing_street',
                'billing_number',
                'billing_complement',
                'billing_neighborhood',
                'billing_city',
                'billing_state',
            ]);
        });
    }
};
