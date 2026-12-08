<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Billing\Invoice\SyncStripeInvoice;
use App\Enums\Invoice\Status as InvoiceStatus;
use App\Exceptions\Billing\RefundException;
use App\Http\Requests\App\Billing\StoreRefundRequestRequest;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\RefundRequest;
use App\Support\Billing\CreateRefundRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Cashier\Cashier;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class RefundRequestController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $user = $request->user();
        $account = $user->account;

        abort_unless($user->isAccountOwner() && $account !== null, SymfonyResponse::HTTP_FORBIDDEN);

        $this->syncInvoicesOnDemandIfEmpty($account);

        $refundRequests = RefundRequest::query()
            ->where('account_id', $account->id)
            ->latest()
            ->get();

        $requestsByStripeInvoice = $refundRequests
            ->filter(fn (RefundRequest $req): bool => filled($req->stripe_invoice_id))
            ->groupBy('stripe_invoice_id');

        $invoices = Invoice::query()
            ->where('account_id', $account->id)
            ->paid()
            ->latest('paid_at')
            ->limit(50)
            ->get()
            ->map(function (Invoice $invoice) use ($requestsByStripeInvoice): array {
                $existing = $requestsByStripeInvoice
                    ->get($invoice->stripe_id, collect())
                    ->first(fn (RefundRequest $req): bool => $req->status->isBlockingDuplicate());

                $remainingCents = max(0, $invoice->amount_paid - $invoice->amount_refunded);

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
                    'card_brand' => $invoice->card_brand,
                    'paid_at' => $invoice->paid_at?->utc()->toIso8601String(),
                    'is_fully_refunded' => $remainingCents <= 0,
                    'existing_protocol' => $existing?->protocol,
                    'existing_status' => $existing?->status->value,
                    'can_request_refund' => $remainingCents > 0 && $existing === null,
                ];
            })
            ->values()
            ->all();

        $requestsPayload = $refundRequests
            ->map(fn (RefundRequest $req): array => [
                'id' => $req->id,
                'protocol' => $req->protocol,
                'stripe_invoice_id' => $req->stripe_invoice_id,
                'stripe_refund_id' => $req->stripe_refund_id,
                'amount_cents' => $req->amount_cents,
                'currency' => $req->currency,
                'payment_method' => $req->payment_method,
                'status' => $req->status->value,
                'status_label' => $req->status->label(),
                'reason' => $req->reason,
                'details' => $req->details,
                'decision_notes' => $req->decision_notes,
                'created_at' => $req->created_at?->utc()->toIso8601String(),
                'refunded_at' => $req->refunded_at?->utc()->toIso8601String(),
            ])
            ->values()
            ->all();

        $hasZeroAmountInvoice = Invoice::query()
            ->where('account_id', $account->id)
            ->where('status', InvoiceStatus::Paid)
            ->where('amount_paid', 0)
            ->exists();

        return Inertia::render('app/settings/account/Refunds', [
            'invoices' => $invoices,
            'refundRequests' => $requestsPayload,
            'reasons' => RefundRequest::REASONS,
            'paymentMethods' => RefundRequest::PAYMENT_METHODS,
            'submittedProtocol' => $request->session()->get('refund_request_protocol'),
            'onTrial' => $account->onTrial(),
            'hasZeroAmountInvoice' => $hasZeroAmountInvoice,
        ]);
    }

    private function syncInvoicesOnDemandIfEmpty(Account $account): void
    {
        if (! $account->hasStripeId() || blank(config('cashier.secret'))) {
            return;
        }

        if (Invoice::query()->where('account_id', $account->id)->exists()) {
            return;
        }

        try {
            $stripeInvoices = Cashier::stripe()->invoices->all([
                'customer' => $account->stripe_id,
                'limit' => 25,
                'expand' => ['data.payments'],
            ]);

            foreach ($stripeInvoices->data as $stripeInvoice) {
                SyncStripeInvoice::fromStripe($stripeInvoice->toArray());
            }
        } catch (Throwable $e) {
            Log::warning('On-demand Stripe invoice sync failed on refunds page.', [
                'account_id' => $account->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function store(
        StoreRefundRequestRequest $request,
        CreateRefundRequest $createRefundRequest,
    ): RedirectResponse {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $user = $request->user();
        $account = $user->account;

        abort_unless($user->isAccountOwner() && $account !== null, SymfonyResponse::HTTP_FORBIDDEN);

        $invoice = Invoice::query()->find($request->validated('invoice_id'));

        if ($invoice === null) {
            return back()->withErrors([
                'invoice_id' => 'The selected invoice could not be found.',
            ]);
        }

        if ($invoice->account_id !== $account->id) {
            abort(SymfonyResponse::HTTP_FORBIDDEN);
        }

        try {
            $refundRequest = $createRefundRequest->createForAccount(
                account: $account,
                user: $user,
                invoice: $invoice,
                reason: (string) $request->validated('reason'),
                details: $request->validated('details'),
                source: RefundRequest::SOURCE_BILLING_FORM,
                paymentMethod: $request->validated('payment_method'),
                contactEmail: $user->email,
                actor: $user->email,
            );
        } catch (RefundException $e) {
            return back()->withErrors([
                'invoice_id' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('app.settings.account.billing.refunds.index')
            ->with('refund_request_protocol', $refundRequest->protocol)
            ->with('flash.success', __('billing.refunds.submitted_flash', ['protocol' => $refundRequest->protocol]));
    }
}
