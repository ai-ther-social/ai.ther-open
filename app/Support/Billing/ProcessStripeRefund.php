<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Enums\Billing\RefundRequestStatus;
use App\Exceptions\Billing\RefundException;
use App\Mail\RefundRequestUpdatedMail;
use App\Models\Account;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ProcessStripeRefund
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
    ) {}

    public function execute(
        RefundRequest $refundRequest,
        ?int $amountCents = null,
        bool $cancelSubscription = false,
        ?User $reviewer = null,
        ?string $decisionNotes = null,
        ?string $actor = null,
    ): RefundRequest {
        if ($refundRequest->status === RefundRequestStatus::Refunded || $refundRequest->stripe_refund_id !== null) {
            return $refundRequest;
        }

        $refundRequest->loadMissing(['invoice', 'account.owner']);

        $targetAmount = $amountCents ?? $refundRequest->amount_cents;

        if ($targetAmount <= 0) {
            throw new RefundException(
                'invalid_amount',
                'Refund amount must be greater than zero.',
            );
        }

        $invoice = $refundRequest->invoice;

        if ($invoice !== null) {
            $remainingCents = $invoice->amount_paid - $invoice->amount_refunded;

            if ($remainingCents <= 0) {
                throw new RefundException(
                    'already_refunded',
                    'This invoice has already been fully refunded.',
                );
            }

            if ($targetAmount > $remainingCents) {
                throw new RefundException(
                    'invalid_amount',
                    'Refund amount exceeds the remaining refundable balance on this invoice.',
                );
            }
        }

        if (blank($refundRequest->stripe_invoice_id) && blank($refundRequest->stripe_payment_intent_id)) {
            throw new RefundException(
                'missing_stripe_reference',
                'This refund request is not linked to a Stripe invoice or payment intent.',
            );
        }

        if (! $this->stripeClientFactory->isConfigured()) {
            throw new RefundException(
                'stripe_not_configured',
                'Stripe secret key is not configured for this environment.',
            );
        }

        $stripe = $this->stripeClientFactory->make();

        $paymentIntentId = $refundRequest->stripe_payment_intent_id;
        $chargeId = null;

        if (filled($refundRequest->stripe_invoice_id)) {
            try {
                $stripeInvoice = $stripe->invoices->retrieve(
                    $refundRequest->stripe_invoice_id,
                    ['expand' => ['payment_intent', 'charge', 'payments']],
                );
            } catch (Throwable $e) {
                throw new RefundException(
                    'stripe_error',
                    "Could not retrieve Stripe invoice: {$e->getMessage()}",
                    previous: $e,
                );
            }

            $invoiceArray = is_array($stripeInvoice) ? $stripeInvoice : $stripeInvoice->toArray();

            if ($this->hasActiveDispute($invoiceArray)) {
                throw new RefundException(
                    'active_dispute',
                    'This charge has an active bank dispute and cannot be refunded automatically.',
                );
            }

            $resolvedPaymentIntent = $this->extractPaymentIntentId($invoiceArray);
            $resolvedCharge = $this->extractChargeId($invoiceArray);

            if (filled($resolvedPaymentIntent)) {
                $paymentIntentId = $resolvedPaymentIntent;
            }

            if (filled($resolvedCharge)) {
                $chargeId = $resolvedCharge;
            }
        }

        if (blank($paymentIntentId) && blank($chargeId)) {
            throw new RefundException(
                'missing_payment_reference',
                'Could not resolve a Stripe payment intent or charge for this invoice.',
            );
        }

        $refundParams = [
            'amount' => $targetAmount,
            'reason' => 'requested_by_customer',
            'metadata' => [
                'refund_request_id' => $refundRequest->id,
                'protocol' => $refundRequest->protocol,
            ],
        ];

        if (filled($paymentIntentId)) {
            $refundParams['payment_intent'] = $paymentIntentId;
        } else {
            $refundParams['charge'] = $chargeId;
        }

        try {
            $stripeRefund = $stripe->refunds->create(
                $refundParams,
                ['idempotency_key' => "refund-request-{$refundRequest->id}"],
            );
        } catch (Throwable $e) {
            throw new RefundException(
                'stripe_error',
                "Stripe refund failed: {$e->getMessage()}",
                previous: $e,
            );
        }

        $refundArray = is_array($stripeRefund) ? $stripeRefund : $stripeRefund->toArray();
        $stripeRefundId = (string) ($refundArray['id'] ?? '');
        $actualRefundedCents = (int) ($refundArray['amount'] ?? $targetAmount);
        $refundPaymentIntent = $refundArray['payment_intent'] ?? $paymentIntentId;

        if (is_array($refundPaymentIntent)) {
            $refundPaymentIntent = $refundPaymentIntent['id'] ?? $paymentIntentId;
        }

        $refundRequest->stripe_refund_id = $stripeRefundId !== '' ? $stripeRefundId : null;
        $refundRequest->stripe_payment_intent_id = is_string($refundPaymentIntent) && $refundPaymentIntent !== ''
            ? $refundPaymentIntent
            : $paymentIntentId;
        $refundRequest->amount_cents = $actualRefundedCents;
        $refundRequest->status = RefundRequestStatus::Refunded;
        $refundRequest->refunded_at = now();
        $refundRequest->reviewed_at = now();

        if ($reviewer !== null) {
            $refundRequest->reviewed_by_user_id = $reviewer->id;
        }

        if ($decisionNotes !== null && trim($decisionNotes) !== '') {
            $refundRequest->decision_notes = trim($decisionNotes);
        }

        $refundRequest->appendHistory(
            'refunded',
            $actor ?? $reviewer?->email ?? 'system',
            $stripeRefundId !== '' ? "Stripe refund {$stripeRefundId} executed ({$actualRefundedCents} cents)." : 'Stripe refund executed.',
        );

        $refundRequest->save();

        if ($cancelSubscription && $refundRequest->account instanceof Account) {
            $subscription = $refundRequest->account->validSubscription();

            if ($subscription !== null && ! $subscription->canceled()) {
                $subscription->cancel();
            }
        }

        $this->sendUpdatedEmail($refundRequest);

        return $refundRequest->refresh();
    }

    /**
     * @param  array<string, mixed>  $invoiceArray
     */
    private function hasActiveDispute(array $invoiceArray): bool
    {
        if (data_get($invoiceArray, 'charge.disputed') === true) {
            return true;
        }

        if (data_get($invoiceArray, 'payment_intent.latest_charge.disputed') === true) {
            return true;
        }

        if (data_get($invoiceArray, 'payment_intent.disputed') === true) {
            return true;
        }

        if (data_get($invoiceArray, 'disputed') === true) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $invoiceArray
     */
    private function extractPaymentIntentId(array $invoiceArray): ?string
    {
        $candidates = [
            data_get($invoiceArray, 'payment_intent.id'),
            data_get($invoiceArray, 'payment_intent'),
            data_get($invoiceArray, 'charge.payment_intent.id'),
            data_get($invoiceArray, 'charge.payment_intent'),
            data_get($invoiceArray, 'payments.data.0.payment.payment_intent.id'),
            data_get($invoiceArray, 'payments.data.0.payment.payment_intent'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $invoiceArray
     */
    private function extractChargeId(array $invoiceArray): ?string
    {
        $candidates = [
            data_get($invoiceArray, 'charge.id'),
            data_get($invoiceArray, 'charge'),
            data_get($invoiceArray, 'payment_intent.latest_charge.id'),
            data_get($invoiceArray, 'payment_intent.latest_charge'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return null;
    }

    private function sendUpdatedEmail(RefundRequest $refundRequest): void
    {
        if (blank($refundRequest->contact_email)) {
            return;
        }

        $mailable = new RefundRequestUpdatedMail($refundRequest);

        $locale = $refundRequest->account?->owner?->locale?->value;

        if ($locale !== null) {
            $mailable->locale($locale);
        }

        Mail::to($refundRequest->contact_email)->queue($mailable);
    }
}
