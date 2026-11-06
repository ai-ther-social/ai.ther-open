<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnnualPayment>
 */
class AnnualPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'plan_id' => Plan::factory(),
            'amount_cents' => 39000,
            'method' => 'pix',
            'status' => 'pending',
        ];
    }
}
