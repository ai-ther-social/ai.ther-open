<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Billing\RefundRequestStatus;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RefundRequest>
 */
class RefundRequestFactory extends Factory
{
    protected $model = RefundRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'protocol' => 'RF-'.now()->utc()->format('Ymd').'-'.strtoupper(fake()->unique()->bothify('??????')),
            'account_id' => Account::factory(),
            'user_id' => User::factory(),
            'invoice_id' => Invoice::factory(),
            'stripe_invoice_id' => 'in_'.fake()->bothify('????????????????'),
            'stripe_payment_intent_id' => null,
            'stripe_refund_id' => null,
            'amount_cents' => 4900,
            'currency' => 'brl',
            'payment_method' => RefundRequest::METHOD_CARD,
            'source' => RefundRequest::SOURCE_BILLING_FORM,
            'status' => RefundRequestStatus::Received,
            'reason' => 'accidental_renewal',
            'details' => 'Requested refund for recent charge.',
            'contact_email' => fake()->safeEmail(),
            'decision_notes' => null,
            'reviewed_by_user_id' => null,
            'reviewed_at' => null,
            'refunded_at' => null,
            'meta' => [
                'history' => [
                    [
                        'action' => 'created',
                        'actor' => 'customer',
                        'at' => now()->utc()->toIso8601String(),
                    ],
                ],
            ],
        ];
    }

    public function publicForm(): static
    {
        return $this->state([
            'account_id' => null,
            'user_id' => null,
            'invoice_id' => null,
            'stripe_invoice_id' => null,
            'source' => RefundRequest::SOURCE_PUBLIC_FORM,
            'amount_cents' => 0,
        ]);
    }

    public function supportMcp(): static
    {
        return $this->state([
            'source' => RefundRequest::SOURCE_SUPPORT_MCP,
        ]);
    }

    public function refunded(?string $stripeRefundId = null): static
    {
        return $this->state([
            'status' => RefundRequestStatus::Refunded,
            'stripe_refund_id' => $stripeRefundId ?? 're_'.fake()->unique()->bothify('????????????????'),
            'refunded_at' => now(),
            'reviewed_at' => now(),
        ]);
    }
}
