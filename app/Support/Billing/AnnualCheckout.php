<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Contracts\Billing\AnnualChargeGateway;
use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;
use App\Services\Billing\Woovi\Exception\WooviUnavailable;
use App\Services\Billing\Woovi\WooviAnnualChargeGateway;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Cashier\Cashier;
use RuntimeException;
use UnexpectedValueException;

class AnnualCheckout
{
    public function start(Account $account, Plan $plan, string $method): string
    {
        if (! in_array($method, ['pix', 'boleto'], true)) {
            throw new UnexpectedValueException('Unsupported annual payment method.');
        }

        if (CarbonImmutable::now()->addDay()->addYearNoOverflow()->isAfter(
            CarbonImmutable::parse('2038-01-19 03:14:07', 'UTC')
        )) {
            throw new UnexpectedValueException('Annual access would exceed the supported payment date range.');
        }

        $lastFailure = null;

        foreach ($this->providers() as $provider) {
            try {
                return $provider === AnnualPayment::PROVIDER_WOOVI
                    ? $this->startWoovi($account, $plan, $method)
                    : $this->startStripe($account, $plan, $method);
            } catch (WooviUnavailable $exception) {
                report($exception);

                $lastFailure = $exception;
            }
        }

        throw $lastFailure ?? new RuntimeException('No annual payment provider is configured.');
    }

    private function providers(): array
    {
        return array_values(array_filter(config('trypost.billing.annual_providers') ?: [
            AnnualPayment::PROVIDER_STRIPE,
        ]));
    }

    private function startStripe(Account $account, Plan $plan, string $method): string
    {
        $account->createOrGetStripeCustomer([
            'email' => $account->stripeEmail(),
            'name' => $account->stripeName(),
        ]);

        return DB::transaction(function () use ($account, $plan, $method): string {
            $account = Account::query()->lockForUpdate()->findOrFail($account->id);

            $pending = $account->annualPayments()->where('status', 'pending')->latest()->first();

            if ($pending?->stripe_checkout_session_id) {
                $session = Cashier::stripe()->checkout->sessions->retrieve($pending->stripe_checkout_session_id);

                if ($session->status === 'open' && $pending->plan_id === $plan->id && $pending->method === $method) {
                    return $session->url;
                }

                if ($session->status === 'complete') {
                    if ($pending->plan_id === $plan->id && $pending->method === 'boleto' && $method === 'boleto' && is_string($session->payment_intent)) {
                        $intent = Cashier::stripe()->paymentIntents->retrieve($session->payment_intent);
                        $voucherUrl = data_get($intent, 'next_action.boleto_display_details.hosted_voucher_url');

                        if (is_string($voucherUrl) && str_starts_with($voucherUrl, 'https://')) {
                            return $voucherUrl;
                        }
                    }

                    return route('app.billing.processing', ['session_id' => $session->id]);
                }

                if ($session->status === 'open') {
                    Cashier::stripe()->checkout->sessions->expire($pending->stripe_checkout_session_id);
                } elseif ($session->status !== 'expired') {
                    throw new UnexpectedValueException('An annual payment is already pending.');
                }

                $pending->update(['status' => 'expired']);
            } elseif ($pending) {
                throw new UnexpectedValueException('An annual payment is already pending.');
            }

            $amount = $plan->annual_price_cents;

            if (! $plan->annualAvailable() || ! is_int($amount) || $amount < ($method === 'boleto' ? 500 : 50)) {
                throw new UnexpectedValueException('Annual price is unavailable for this payment method.');
            }

            $payment = $account->annualPayments()->create([
                'plan_id' => $plan->id,
                'amount_cents' => $amount,
                'method' => $method,
                'status' => 'pending',
            ]);

            $session = Cashier::stripe()->checkout->sessions->create([
                'mode' => 'payment',
                'customer' => $account->stripe_id,
                'payment_method_types' => [$method],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'brl',
                        'unit_amount' => $amount,
                        'product_data' => ['name' => $plan->name.' — 12 meses (sem renovação automática)'],
                    ],
                    'quantity' => 1,
                ]],
                'client_reference_id' => (string) $payment->id,
                'metadata' => ['annual_payment_id' => (string) $payment->id],
                'payment_intent_data' => [
                    'metadata' => ['annual_payment_id' => (string) $payment->id],
                ],
                'success_url' => route('app.billing.processing').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('app.billing.index', ['interval' => 'yearly']),
                'locale' => 'pt-BR',
            ], ['idempotency_key' => 'annual-checkout-'.$payment->id]);

            $payment->update(['stripe_checkout_session_id' => $session->id]);

            return $session->url;
        });
    }

    private function startWoovi(Account $account, Plan $plan, string $method): string
    {
        return DB::transaction(function () use ($account, $plan, $method): string {
            $account = Account::query()->lockForUpdate()->findOrFail($account->id);
            $gateway = app(WooviAnnualChargeGateway::class);

            $pending = $account->annualPayments()->pending()->latest()->first();

            if ($pending) {
                $status = $gateway->currentStatus($pending);

                if ($status === AnnualChargeGateway::OPEN && $pending->plan_id === $plan->id && $pending->method === $method) {
                    return $gateway->payUrl($pending)
                        ?? throw new UnexpectedValueException('Woovi did not return a payment URL.');
                }

                if ($status === AnnualChargeGateway::COMPLETED) {
                    return route('app.billing.processing', ['payment_id' => $pending->id]);
                }

                if ($status === AnnualChargeGateway::OPEN) {
                    $gateway->cancel($pending);
                } elseif ($status !== AnnualChargeGateway::EXPIRED) {
                    throw new UnexpectedValueException('An annual payment is already pending.');
                }

                $pending->update(['status' => 'expired']);
            }

            $amount = $plan->annual_price_cents;

            if (! $plan->annualAvailable() || ! is_int($amount) || $amount < 50) {
                throw new UnexpectedValueException('Annual price is unavailable for this payment method.');
            }

            $payment = $account->annualPayments()->create([
                'plan_id' => $plan->id,
                'amount_cents' => $amount,
                'method' => $method,
                'status' => 'pending',
                'provider' => AnnualPayment::PROVIDER_WOOVI,
            ]);

            return $gateway->createCharge($account, $plan, $payment);
        });
    }

    /** @param array<string, mixed> $payload */
    public function fulfillWooviCharge(array $payload, string $event): void
    {
        $correlationId = data_get($payload, 'charge.correlationID');

        if (! is_string($correlationId) || ! in_array($event, [
            'OPENPIX:CHARGE_COMPLETED',
            'OPENPIX:CHARGE_EXPIRED',
        ], true)) {
            return;
        }

        DB::transaction(function () use ($payload, $event, $correlationId): void {
            $payment = AnnualPayment::query()
                ->where('provider', AnnualPayment::PROVIDER_WOOVI)
                ->where('woovi_correlation_id', $correlationId)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return;
            }

            if ((int) data_get($payload, 'charge.value') !== $payment->amount_cents) {
                throw new UnexpectedValueException('Woovi charge amount mismatch.');
            }

            if (in_array($payment->status, ['paid', 'refunded'], true)) {
                return;
            }

            if ($event === 'OPENPIX:CHARGE_EXPIRED') {
                $payment->update(['status' => 'expired']);

                return;
            }

            if (data_get($payload, 'charge.status') !== 'COMPLETED'
                || ! in_array($payment->status, ['pending', 'failed'], true)) {
                return;
            }

            $this->markPaid($payment, ['woovi_end_to_end_id' => data_get($payload, 'pix.endToEndId')]);
        });
    }

    /** @param array<string, mixed> $attributes */
    private function markPaid(AnnualPayment $payment, array $attributes = []): void
    {
        $paidAt = CarbonImmutable::now();

        $payment->update([
            ...$attributes,
            'status' => 'paid',
            'paid_at' => $paidAt,
            'access_ends_at' => $paidAt->addYearNoOverflow(),
        ]);

        $payment->account->update(['plan_id' => $payment->plan_id, 'trial_ends_at' => null]);
    }

    /** @param array<string, mixed> $session */
    public function fulfill(array $session, string $event): void
    {
        $paymentId = data_get($session, 'metadata.annual_payment_id');

        if (! is_string($paymentId) || ! in_array($event, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
            'checkout.session.async_payment_failed',
            'checkout.session.expired',
        ], true)) {
            return;
        }

        DB::transaction(function () use ($session, $event, $paymentId): void {
            $payment = AnnualPayment::query()->lockForUpdate()->find($paymentId);

            if (! $payment || $payment->stripe_checkout_session_id !== data_get($session, 'id')
                || $payment->account->stripe_id !== data_get($session, 'customer')
                || data_get($session, 'mode') !== 'payment'
                || data_get($session, 'currency') !== 'brl'
                || (int) data_get($session, 'amount_total') !== $payment->amount_cents) {
                throw new UnexpectedValueException('Annual checkout session mismatch.');
            }

            if (in_array($payment->status, ['paid', 'refunded'], true)) {
                return;
            }

            if (in_array($event, ['checkout.session.async_payment_failed', 'checkout.session.expired'], true)) {
                $payment->update(['status' => $event === 'checkout.session.expired' ? 'expired' : 'failed']);

                return;
            }

            if (data_get($session, 'payment_status') !== 'paid' || ! in_array($payment->status, ['pending', 'failed'], true)) {
                return;
            }

            $this->markPaid($payment, ['stripe_payment_intent_id' => data_get($session, 'payment_intent')]);
        });
    }

    /** @param array<string, mixed> $charge */
    public function refund(array $charge): void
    {
        if (! data_get($charge, 'refunded') || ! is_string(data_get($charge, 'payment_intent'))) {
            return;
        }

        $paymentIntentId = data_get($charge, 'payment_intent');
        $payment = AnnualPayment::query()->where('stripe_payment_intent_id', $paymentIntentId)->first();

        if (! $payment) {
            $paymentIntent = Cashier::stripe()->paymentIntents->retrieve($paymentIntentId);
            $paymentId = data_get($paymentIntent, 'metadata.annual_payment_id');

            if (! is_string($paymentId)) {
                return;
            }

            $payment = AnnualPayment::query()->find($paymentId);

            if (! $payment || $payment->account->stripe_id !== $paymentIntent->customer
                || $payment->amount_cents !== $paymentIntent->amount) {
                throw new UnexpectedValueException('Annual payment refund mismatch.');
            }
        }

        DB::transaction(function () use ($payment, $paymentIntentId): void {
            $payment = AnnualPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if (in_array($payment->status, ['paid', 'pending', 'failed'], true)) {
                $payment->update([
                    'stripe_payment_intent_id' => $paymentIntentId,
                    'status' => 'refunded',
                ]);
            }
        });
    }
}
