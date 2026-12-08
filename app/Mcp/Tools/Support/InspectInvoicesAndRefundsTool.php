<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Support;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\RefundRequest;
use App\Support\Mcp\SupportActionLinks;
use App\Support\Mcp\SupportMcpConfig;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly(true)]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
#[Description('Inspect recent paid invoices, remaining refundable balances, auto-refund eligibility, and existing refund requests for an account.')]
class InspectInvoicesAndRefundsTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'account_id' => ['required', 'uuid'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $account = Account::query()->with('owner:id,email')->find($validated['account_id']);

        if (! $account instanceof Account) {
            return Response::error('Account not found.');
        }

        $limit = (int) ($validated['limit'] ?? 20);
        $policy = SupportMcpConfig::settings();

        $refundRequests = RefundRequest::query()
            ->where('account_id', $account->id)
            ->latest()
            ->limit($limit)
            ->get();

        $disallowedInvoiceIds = RefundRequest::query()
            ->where('account_id', $account->id)
            ->whereNotNull('stripe_invoice_id')
            ->pluck('stripe_invoice_id')
            ->unique()
            ->all();

        $invoices = Invoice::query()
            ->where('account_id', $account->id)
            ->latest('paid_at')
            ->limit($limit)
            ->get()
            ->map(function (Invoice $invoice) use ($policy, $disallowedInvoiceIds): array {
                $remainingCents = max(0, $invoice->amount_paid - $invoice->amount_refunded);
                $daysSincePaid = $invoice->paid_at !== null
                    ? (int) floor($invoice->paid_at->diffInSeconds(now(), false) / 86400)
                    : null;

                $eligibleForAutoRefund = $policy['allow_auto_refund']
                    && $invoice->amount_paid > 0
                    && $remainingCents > 0
                    && $daysSincePaid !== null
                    && $daysSincePaid >= 0
                    && $daysSincePaid <= $policy['auto_refund_max_days']
                    && $remainingCents <= $policy['auto_refund_max_cents']
                    && ! in_array($invoice->stripe_id, $disallowedInvoiceIds, true);

                return [
                    'id' => $invoice->id,
                    'stripe_id' => $invoice->stripe_id,
                    'number' => $invoice->number,
                    'amount_paid' => $invoice->amount_paid,
                    'amount_refunded' => $invoice->amount_refunded,
                    'remaining_refundable_cents' => $remainingCents,
                    'currency' => strtolower($invoice->currency->value),
                    'payment_method' => filled($invoice->card_brand)
                        ? RefundRequest::METHOD_CARD
                        : RefundRequest::METHOD_UNKNOWN,
                    'paid_at' => $invoice->paid_at?->utc()->toIso8601String(),
                    'days_since_paid' => $daysSincePaid,
                    'eligible_for_auto_refund' => $eligibleForAutoRefund,
                ];
            })
            ->values()
            ->all();

        $requestsPayload = $refundRequests
            ->map(fn (RefundRequest $req): array => [
                'id' => $req->id,
                'protocol' => $req->protocol,
                'stripe_invoice_id' => $req->stripe_invoice_id,
                'status' => $req->status->value,
                'stripe_refund_id' => $req->stripe_refund_id,
                'amount_cents' => $req->amount_cents,
                'currency' => $req->currency,
                'reason' => $req->reason,
                'source' => $req->source,
                'created_at' => $req->created_at?->utc()->toIso8601String(),
                'refunded_at' => $req->refunded_at?->utc()->toIso8601String(),
            ])
            ->values()
            ->all();

        return Response::structured([
            'account_id' => $account->id,
            'owner_email' => $account->owner?->email,
            'auto_refund_policy' => [
                'allow_auto_refund' => $policy['allow_auto_refund'],
                'max_days' => $policy['auto_refund_max_days'],
                'max_cents' => $policy['auto_refund_max_cents'],
            ],
            'invoices' => $invoices,
            'refund_requests' => $requestsPayload,
            'action_links' => SupportActionLinks::forTopic('billing'),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->string()->description('Account UUID to inspect invoices and refund requests for.')->required(),
            'limit' => $schema->integer()->description('Maximum number of invoices and refund requests to return (1-50, default 20).'),
        ];
    }
}
