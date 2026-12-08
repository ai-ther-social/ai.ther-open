<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Enums\Billing\RefundRequestStatus;
use App\Exceptions\Billing\RefundException;
use App\Mail\RefundRequestConfirmationMail;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class CreateRefundRequest
{
    public function createForAccount(
        Account $account,
        ?User $user,
        Invoice $invoice,
        string $reason,
        ?string $details = null,
        string $source = RefundRequest::SOURCE_BILLING_FORM,
        ?string $paymentMethod = null,
        ?string $contactEmail = null,
        ?string $actor = null,
    ): RefundRequest {
        if ($invoice->account_id !== $account->id) {
            throw new RefundException(
                'invoice_not_found',
                'The selected invoice does not belong to this account.',
            );
        }

        if ($invoice->amount_paid <= 0) {
            throw new RefundException(
                'invoice_not_paid',
                'Only paid invoices are eligible for a refund request.',
            );
        }

        $remainingCents = $invoice->amount_paid - $invoice->amount_refunded;

        if ($remainingCents <= 0) {
            throw new RefundException(
                'already_refunded',
                'This invoice has already been fully refunded.',
            );
        }

        $hasBlockingRequest = RefundRequest::query()
            ->where('stripe_invoice_id', $invoice->stripe_id)
            ->whereIn('status', RefundRequestStatus::blockingValues())
            ->exists();

        if ($hasBlockingRequest) {
            throw new RefundException(
                'duplicate_request',
                'A refund request already exists for this invoice.',
            );
        }

        $resolvedPaymentMethod = $this->resolvePaymentMethod($invoice, $paymentMethod);
        $resolvedEmail = trim((string) ($contactEmail ?: ($user?->email ?? $account->owner?->email ?? '')));
        $currency = strtolower($invoice->currency->value);

        $refundRequest = new RefundRequest([
            'protocol' => RefundRequest::generateProtocol(),
            'account_id' => $account->id,
            'user_id' => $user?->id,
            'invoice_id' => $invoice->id,
            'stripe_invoice_id' => $invoice->stripe_id,
            'amount_cents' => $remainingCents,
            'currency' => $currency,
            'payment_method' => $resolvedPaymentMethod,
            'source' => $source,
            'status' => RefundRequestStatus::Received,
            'reason' => $reason,
            'details' => $details !== null && trim($details) !== '' ? trim($details) : null,
            'contact_email' => $resolvedEmail,
            'meta' => [
                'invoice_number' => $invoice->number,
                'paid_at' => $invoice->paid_at?->utc()->toIso8601String(),
            ],
        ]);

        $refundRequest->appendHistory(
            'created',
            $actor ?? ($resolvedEmail !== '' ? $resolvedEmail : $source),
            "Refund request submitted via {$source}.",
        );

        $refundRequest->save();

        $this->sendConfirmationEmail($refundRequest, $user ?? $account->owner);

        return $refundRequest;
    }

    /**
     * Create a refund request from the public fallback form without revealing
     * whether an account or charge exists.
     *
     * @param  array{
     *     contact_email: string,
     *     reason: string,
     *     details?: ?string,
     *     payment_method?: ?string,
     *     approximate_date?: ?string,
     *     approximate_amount?: ?string,
     *     currency?: ?string
     * }  $data
     */
    public function createPublic(array $data): RefundRequest
    {
        $contactEmail = strtolower(trim($data['contact_email']));
        $paymentMethod = in_array($data['payment_method'] ?? null, RefundRequest::PAYMENT_METHODS, true)
            ? (string) $data['payment_method']
            : RefundRequest::METHOD_UNKNOWN;
        $details = isset($data['details']) && trim((string) $data['details']) !== ''
            ? trim((string) $data['details'])
            : null;
        $approximateDate = isset($data['approximate_date']) && trim((string) $data['approximate_date']) !== ''
            ? trim((string) $data['approximate_date'])
            : null;
        $approximateAmount = isset($data['approximate_amount']) && trim((string) $data['approximate_amount']) !== ''
            ? trim((string) $data['approximate_amount'])
            : null;

        $meta = [];

        if ($approximateDate !== null) {
            $meta['approximate_date'] = $approximateDate;
        }

        if ($approximateAmount !== null) {
            $meta['approximate_amount'] = $approximateAmount;
        }

        $refundRequest = new RefundRequest([
            'protocol' => RefundRequest::generateProtocol(),
            'account_id' => null,
            'user_id' => null,
            'invoice_id' => null,
            'stripe_invoice_id' => null,
            'amount_cents' => 0,
            'currency' => strtolower((string) ($data['currency'] ?? 'brl')),
            'payment_method' => $paymentMethod,
            'source' => RefundRequest::SOURCE_PUBLIC_FORM,
            'status' => RefundRequestStatus::Received,
            'reason' => $data['reason'],
            'details' => $details,
            'contact_email' => $contactEmail,
            'meta' => $meta,
        ]);

        $refundRequest->appendHistory(
            'created',
            $contactEmail,
            'Public refund request submitted.',
        );

        $refundRequest->save();

        $this->sendConfirmationEmail($refundRequest, null);

        return $refundRequest;
    }

    private function resolvePaymentMethod(Invoice $invoice, ?string $explicitMethod): string
    {
        if ($explicitMethod !== null && in_array($explicitMethod, RefundRequest::PAYMENT_METHODS, true)) {
            return $explicitMethod;
        }

        if (filled($invoice->card_brand)) {
            return RefundRequest::METHOD_CARD;
        }

        return RefundRequest::METHOD_UNKNOWN;
    }

    private function sendConfirmationEmail(RefundRequest $refundRequest, ?User $recipient): void
    {
        if (blank($refundRequest->contact_email)) {
            return;
        }

        $mailable = new RefundRequestConfirmationMail($refundRequest);

        if ($recipient?->locale !== null) {
            $mailable->locale($recipient->locale->value);
        }

        Mail::to($refundRequest->contact_email)->queue($mailable);
    }
}
