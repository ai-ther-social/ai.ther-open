<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\Billing\RefundRequestStatus;
use App\Jobs\Billing\SyncInvoice;
use App\Jobs\Billing\SyncRefundedInvoice;
use App\Models\RefundRequest;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Events\WebhookReceived;
use Stripe\Event as StripeEvent;
use Throwable;

/**
 * Keeps `invoices` in step with Stripe. Every event only names the invoice:
 * the job reads it again from Stripe, so events arriving out of order or twice
 * always end on Stripe's current state.
 */
class StripeInvoiceListener
{
    private const array INVOICE_EVENTS = [
        StripeEvent::TYPE_INVOICE_CREATED,
        StripeEvent::TYPE_INVOICE_DELETED,
        StripeEvent::TYPE_INVOICE_FINALIZED,
        StripeEvent::TYPE_INVOICE_MARKED_UNCOLLECTIBLE,
        StripeEvent::TYPE_INVOICE_PAID,
        StripeEvent::TYPE_INVOICE_PAYMENT_SUCCEEDED,
        StripeEvent::TYPE_INVOICE_UPDATED,
        StripeEvent::TYPE_INVOICE_VOIDED,
    ];

    private const array REFUND_EVENTS = [
        StripeEvent::TYPE_CHARGE_REFUNDED,
        StripeEvent::TYPE_CHARGE_REFUND_UPDATED,
    ];

    /**
     * @return list<string>
     */
    public static function events(): array
    {
        return [...self::INVOICE_EVENTS, ...self::REFUND_EVENTS];
    }

    public function handle(WebhookReceived $event): void
    {
        try {
            $type = data_get($event->payload, 'type');

            if (collect(self::INVOICE_EVENTS)->contains($type)) {
                SyncInvoice::dispatch(data_get($event->payload, 'data.object.id'));

                return;
            }

            if (! collect(self::REFUND_EVENTS)->contains($type)) {
                return;
            }

            $paymentIntentId = data_get($event->payload, 'data.object.payment_intent');

            if (filled($paymentIntentId)) {
                SyncRefundedInvoice::dispatch($paymentIntentId);
            }

            $this->reconcileRefundRequest($event->payload, (string) $type, is_string($paymentIntentId) ? $paymentIntentId : null);
        } catch (Throwable $e) {
            Log::error("Stripe invoice sync error: {$e->getMessage()}", [
                'exception' => $e,
                'payload' => $event->payload,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function reconcileRefundRequest(array $payload, string $type, ?string $paymentIntentId): void
    {
        if (
            $type === StripeEvent::TYPE_CHARGE_REFUND_UPDATED
            && data_get($payload, 'data.object.status') !== 'succeeded'
        ) {
            return;
        }

        $refundId = $type === StripeEvent::TYPE_CHARGE_REFUND_UPDATED
            ? data_get($payload, 'data.object.id')
            : data_get($payload, 'data.object.refunds.data.0.id');

        $stripeRefundId = is_string($refundId) && trim($refundId) !== '' ? trim($refundId) : null;

        if ($stripeRefundId === null && blank($paymentIntentId)) {
            return;
        }

        $refundRequest = null;

        if ($stripeRefundId !== null) {
            $refundRequest = RefundRequest::query()
                ->where('stripe_refund_id', $stripeRefundId)
                ->first();
        }

        if ($refundRequest === null && filled($paymentIntentId)) {
            $refundRequest = RefundRequest::query()
                ->where('stripe_payment_intent_id', $paymentIntentId)
                ->latest()
                ->first();
        }

        if (! $refundRequest instanceof RefundRequest || $refundRequest->status === RefundRequestStatus::Refunded) {
            return;
        }

        if ($stripeRefundId !== null && $refundRequest->stripe_refund_id === null) {
            $alreadyUsed = RefundRequest::query()
                ->where('stripe_refund_id', $stripeRefundId)
                ->whereKeyNot($refundRequest->id)
                ->exists();

            if (! $alreadyUsed) {
                $refundRequest->stripe_refund_id = $stripeRefundId;
            }
        }

        $refundRequest->status = RefundRequestStatus::Refunded;
        $refundRequest->refunded_at ??= now();
        $refundRequest->appendHistory(
            'reconciled_from_webhook',
            'stripe_webhook',
            "Reconciled from Stripe {$type} webhook.",
        );
        $refundRequest->save();
    }
}
