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
            $table->unsignedInteger('annual_price_cents')->nullable()->after('monthly_price_cents');
            $table->decimal('annual_discount_percent', 5, 2)->default(16.67)->after('annual_price_cents');
        });

        DB::table('plans')
            ->select(['id', 'monthly_price_cents', 'annual_discount_percent'])
            ->get()
            ->each(function (object $plan): void {
                $monthlyPriceCents = (int) $plan->monthly_price_cents;
                $discountPercent = (float) $plan->annual_discount_percent;

                // Espelha Plan::annualPriceCentsFor: o desconto vira um número
                // inteiro de meses grátis, mantendo o preço anual redondo.
                $monthsFree = (int) round($discountPercent / 100 * 12);

                DB::table('plans')->where('id', $plan->id)->update([
                    'annual_price_cents' => $monthlyPriceCents * (12 - $monthsFree),
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['annual_price_cents', 'annual_discount_percent']);
        });
    }
};
