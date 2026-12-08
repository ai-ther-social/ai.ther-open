<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Enums\Billing\RefundRequestStatus;
use App\Exceptions\Billing\RefundException;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\RefundRequest;
use App\Support\Billing\CreateRefundRequest;
use App\Support\Billing\ProcessStripeRefund;
use App\Support\Mcp\SupportActionLinks;
use App\Support\Mcp\SupportMcpConfig;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly(false)]
#[IsDestructive(true)]
#[IsOpenWorld(false)]
#[Description('Execute an idempotent Stripe refund ONLY when admin auto-refund guardrails are enabled and the invoice is within the configured day window and maximum amount. Otherwise refuses cleanly and advises using create-refund-request-tool for human review.')]
class IssueStripeRefundTool extends Tool
{
    public function __construct(
        private readonly CreateRefundRequest $createRefundRequest,
        private readonly ProcessStripeRefund $processStripeRefund,
    ) {}

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'account_id' => ['required', 'uuid'],
            'stripe_invoice_id' => ['required', 'string', 'max:128'],
            'reason' => ['required', 'string', Rule::in(RefundRequest::REASONS)],
            'amount_cents' => ['nullable', 'integer', 'min:1'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        $policy = SupportMcpConfig::settings();

        if (! $policy['allow_auto_refund']) {
            return $this->refused(
                'auto_refund_disabled',
                'Automatic refunds via Support MCP are disabled by admin policy. Call create-refund-request-tool to submit a request for human admin review.',
            );
        }

        $account = Account::query()->with('owner')->find($validated['account_id']);

        if (! $account instanceof Account) {
            return Response::error('Account not found.');
        }

        $invoice = Invoice::query()
            ->where('account_id', $account->id)
            ->where('stripe_id', $validated['stripe_invoice_id'])
            ->first();

        if (! $invoice instanceof Invoice) {
            return Response::error('Invoice not found for this account.');
        }

        $existingRefunded = RefundRequest::query()
            ->where('account_id', $account->id)
            ->where('stripe_invoice_id', $invoice->stripe_id)
            ->where(function ($query): void {
                $query->where('status', RefundRequestStatus::Refunded->value)
                    ->orWhereNotNull('stripe_refund_id');
            })
            ->latest()
            ->first();

        if ($existingRefunded instanceof RefundRequest) {
            return Response::structured([
                'refunded' => true,
                'idempotent' => true,
                'refund_request_id' => $existingRefunded->id,
                'protocol' => $existingRefunded->protocol,
                'status' => $existingRefunded->status->value,
                'stripe_invoice_id' => $existingRefunded->stripe_invoice_id,
                'stripe_refund_id' => $existingRefunded->stripe_refund_id,
                'amount_cents' => $existingRefunded->amount_cents,
                'currency' => $existingRefunded->currency,
                'refunded_at' => $existingRefunded->refunded_at?->utc()->toIso8601String(),
                'action_links' => SupportActionLinks::forTopic('billing'),
            ]);
        }

        $hasDeniedRequest = RefundRequest::query()
            ->where('account_id', $account->id)
            ->where('stripe_invoice_id', $invoice->stripe_id)
            ->where('status', RefundRequestStatus::Denied->value)
            ->exists();

        if ($hasDeniedRequest) {
            return $this->refused(
                'previously_denied',
                'A previous refund request for this invoice was denied. Automatic refunds cannot override a denied decision.',
            );
        }

        $remainingCents = max(0, $invoice->amount_paid - $invoice->amount_refunded);

        if ($invoice->amount_paid <= 0 || $remainingCents <= 0) {
            return $this->refused(
                'already_refunded',
                'This invoice has no remaining refundable balance.',
            );
        }

        $targetAmountCents = isset($validated['amount_cents'])
            ? (int) $validated['amount_cents']
            : $remainingCents;

        if ($targetAmountCents > $remainingCents) {
            return $this->refused(
                'exceeds_remaining_balance',
                'Requested refund amount exceeds the remaining refundable balance on this invoice.',
            );
        }

        $daysSincePaid = $invoice->paid_at !== null
            ? (int) floor($invoice->paid_at->diffInSeconds(now(), false) / 86400)
            : null;

        if ($daysSincePaid === null || $daysSincePaid < 0 || $daysSincePaid > $policy['auto_refund_max_days']) {
            return $this->refused(
                'exceeds_window_days',
                "Invoice exceeds the automatic refund window of {$policy['auto_refund_max_days']} days. Call create-refund-request-tool to escalate for human admin review.",
            );
        }

        if ($targetAmountCents > $policy['auto_refund_max_cents']) {
            return $this->refused(
                'exceeds_max_amount',
                "Refund amount exceeds the automatic refund cap of {$policy['auto_refund_max_cents']} cents. Call create-refund-request-tool to escalate for human admin review.",
            );
        }

        $refundRequest = RefundRequest::query()
            ->where('account_id', $account->id)
            ->where('stripe_invoice_id', $invoice->stripe_id)
            ->whereIn('status', [
                RefundRequestStatus::Received->value,
                RefundRequestStatus::Reviewing->value,
                RefundRequestStatus::Approved->value,
            ])
            ->latest()
            ->first();

        $createdNow = false;

        if (! $refundRequest instanceof RefundRequest) {
            try {
                $refundRequest = $this->createRefundRequest->createForAccount(
                    account: $account,
                    user: $account->owner,
                    invoice: $invoice,
                    reason: (string) $validated['reason'],
                    details: $validated['details'] ?? null,
                    source: RefundRequest::SOURCE_SUPPORT_MCP,
                    contactEmail: $account->owner?->email,
                    actor: 'support_mcp',
                );
                $createdNow = true;
            } catch (RefundException $e) {
                return $this->refused($e->errorCode, $e->getMessage());
            }
        }

        try {
            $processed = $this->processStripeRefund->execute(
                refundRequest: $refundRequest,
                amountCents: $targetAmountCents,
                cancelSubscription: false,
                reviewer: null,
                decisionNotes: 'Auto-refund executed via Support MCP within admin guardrails.',
                actor: 'support_mcp',
            );
        } catch (RefundException $e) {
            if ($createdNow && $e->errorCode === 'active_dispute') {
                $refundRequest->status = RefundRequestStatus::Denied;
                $refundRequest->decision_notes = $e->getMessage();
                $refundRequest->appendHistory('auto_refund_refused', 'support_mcp', $e->getMessage());
                $refundRequest->save();
            }

            return $this->refused($e->errorCode, $e->getMessage());
        }

        return Response::structured([
            'refunded' => true,
            'idempotent' => false,
            'refund_request_id' => $processed->id,
            'protocol' => $processed->protocol,
            'status' => $processed->status->value,
            'stripe_invoice_id' => $processed->stripe_invoice_id,
            'stripe_refund_id' => $processed->stripe_refund_id,
            'amount_cents' => $processed->amount_cents,
            'currency' => $processed->currency,
            'refunded_at' => $processed->refunded_at?->utc()->toIso8601String(),
            'action_links' => SupportActionLinks::forTopic('billing'),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Account UUID owning the invoice.')->required(),
            'stripe_invoice_id' => $schema->string()->description('Stripe invoice ID (in_...) to refund.')->required(),
            'reason' => $schema->string()->description('Refund reason code (accidental_renewal, duplicate_charge, not_using_service, billing_error, service_issue, withdrawal_7_days, other).')->required(),
            'amount_cents' => $schema->integer()->description('Optional partial refund amount in cents. Defaults to full remaining refundable balance.'),
            'details' => $schema->string()->description('Optional context from the customer support conversation.'),
        ];
    }

    private function refused(string $reason, string $message): ResponseFactory
    {
        return Response::structured([
            'refunded' => false,
            'refused_reason' => $reason,
            'message' => $message,
            'recommended_tool' => 'create-refund-request-tool',
            'action_links' => SupportActionLinks::forTopic('billing'),
        ]);
    }
}
