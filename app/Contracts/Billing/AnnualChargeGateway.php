<?php

declare(strict_types=1);

namespace App\Contracts\Billing;

use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;

/**
 * Stripe and Woovi are not interchangeable: Stripe has Pix and boleto
 * disabled on the live account, Woovi has no card. Recurring subscriptions
 * stay on Stripe via Cashier; this covers only the one-off annual purchase.
 */
interface AnnualChargeGateway
{
    /** @return string the URL the payer must visit */
    public function createCharge(Account $account, Plan $plan, AnnualPayment $payment): string;

    /** @return self::OPEN|self::COMPLETED|self::EXPIRED */
    public function currentStatus(AnnualPayment $payment): string;

    /** Reusable pay URL while the charge is still open (boleto voucher). */
    public function payUrl(AnnualPayment $payment): ?string;

    public function cancel(AnnualPayment $payment): void;

    public function refund(AnnualPayment $payment): void;

    public const OPEN = 'open';

    public const COMPLETED = 'completed';

    public const EXPIRED = 'expired';
}
