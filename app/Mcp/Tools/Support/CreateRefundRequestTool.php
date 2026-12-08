<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Exceptions\Billing\RefundException;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\RefundRequest;
use App\Support\Billing\CreateRefundRequest;
use App\Support\Mcp\SupportActionLinks;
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
#[IsDestructive(false)]
#[IsOpenWorld(false)]
#[Description('Create a refund request for human admin review on behalf of a verified customer account and paid Stripe invoice. Enforces ownership, paid status, and duplicate checks.')]
class CreateRefundRequestTool extends Tool
{
    public function __construct(
        private readonly CreateRefundRequest $createRefundRequest,
    ) {}

    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'account_id' => ['required', 'uuid'],
            'stripe_invoice_id' => ['required', 'string', 'max:128'],
            'reason' => ['required', 'string', Rule::in(RefundRequest::REASONS)],
            'details' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['nullable', 'string', Rule::in(RefundRequest::PAYMENT_METHODS)],
        ]);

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

        try {
            $refundRequest = $this->createRefundRequest->createForAccount(
                account: $account,
                user: $account->owner,
                invoice: $invoice,
                reason: (string) $validated['reason'],
                details: $validated['details'] ?? null,
                source: RefundRequest::SOURCE_SUPPORT_MCP,
                paymentMethod: $validated['payment_method'] ?? null,
                contactEmail: $account->owner?->email,
                actor: 'support_mcp',
            );
        } catch (RefundException $e) {
            return Response::error($e->getMessage());
        }

        return Response::structured([
            'refund_request_id' => $refundRequest->id,
            'protocol' => $refundRequest->protocol,
            'status' => $refundRequest->status->value,
            'stripe_invoice_id' => $refundRequest->stripe_invoice_id,
            'amount_cents' => $refundRequest->amount_cents,
            'currency' => $refundRequest->currency,
            'payment_method' => $refundRequest->payment_method,
            'source' => $refundRequest->source,
            'created_at' => $refundRequest->created_at?->utc()->toIso8601String(),
            'action_links' => SupportActionLinks::forTopic('billing'),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Account UUID owning the invoice.')->required(),
            'stripe_invoice_id' => $schema->string()->description('Stripe invoice ID (in_...) to request a refund for.')->required(),
            'reason' => $schema->string()->description('Refund reason code (accidental_renewal, duplicate_charge, not_using_service, billing_error, service_issue, withdrawal_7_days, other).')->required(),
            'details' => $schema->string()->description('Optional context from the customer support conversation.'),
            'payment_method' => $schema->string()->description('Optional payment method (card, pix, unknown).'),
        ];
    }
}
