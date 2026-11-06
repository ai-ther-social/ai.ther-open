<?php

declare(strict_types=1);

namespace App\Services\Billing\Woovi;

use App\Contracts\Billing\AnnualChargeGateway;
use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;
use App\Services\Billing\Woovi\Exception\WooviUnavailable;
use RuntimeException;
use UnexpectedValueException;

/**
 * Annual Pix and boleto payments through Woovi.
 */
class WooviAnnualChargeGateway implements AnnualChargeGateway
{
    public function __construct(private readonly WooviClient $client) {}

    public function createCharge(Account $account, Plan $plan, AnnualPayment $payment): string
    {
        $email = $account->stripeEmail();

        if ($email === '') {
            throw new RuntimeException('A billing email is required to charge a Pix.');
        }

        $customer = ['name' => $account->stripeName(), 'email' => $email];
        $type = 'DYNAMIC';

        if ($payment->method === 'boleto') {
            if (! $account->hasCompleteBillingAddress()) {
                throw new WooviUnavailable('A complete billing address and CPF/CNPJ are required to issue a boleto.');
            }

            $customer['taxID'] = (string) $account->billing_tax_id;
            $customer['address'] = $account->billingAddressPayload();
            unset($customer['address']['tax_id']);
            $type = 'BOLETO';
        }

        $charge = $this->client->createCharge(
            correlationId: $payment->id,
            valueCents: $payment->amount_cents,
            customer: $customer,
            comment: sprintf('%s — 12 meses (sem renovação automática)', $plan->name),
            additionalInfo: [
                'annual_payment_id' => $payment->id,
                'plan' => $plan->slug->value,
                'method' => $payment->method,
            ],
            type: $type,
        );

        if ($charge->valueCents !== $payment->amount_cents) {
            throw new UnexpectedValueException('Woovi charged a different amount than requested.');
        }

        $payment->update([
            'woovi_correlation_id' => $charge->correlationId,
            'woovi_identifier' => $charge->identifier,
        ]);

        return $charge->paymentLinkUrl ?? $this->payUrl($payment)
            ?? throw new UnexpectedValueException('Woovi did not return a payment URL.');
    }

    public function currentStatus(AnnualPayment $payment): string
    {
        $charge = $this->retrieve($payment);

        return match (is_string($charge['status'] ?? null) ? $charge['status'] : '') {
            'COMPLETED' => self::COMPLETED,
            'EXPIRED' => self::EXPIRED,
            default => self::OPEN,
        };
    }

    public function payUrl(AnnualPayment $payment): ?string
    {
        $charge = $this->retrieve($payment);

        $url = $charge['paymentLinkUrl'] ?? null;

        return is_string($url) && str_starts_with($url, 'https://') ? $url : null;
    }

    public function cancel(AnnualPayment $payment): void
    {
        if ($payment->woovi_correlation_id === null) {
            return;
        }

        $this->client->cancelCharge($payment->woovi_correlation_id);
    }

    public function refund(AnnualPayment $payment): void
    {
        if ($payment->woovi_correlation_id === null) {
            throw new UnexpectedValueException('Cannot refund a Woovi payment without a correlation id.');
        }

        $this->client->refundCharge(
            $payment->woovi_correlation_id,
            $payment->amount_cents,
            'Reembolso da assinatura anual ai.ther',
        );
    }

    /**
     * O identificador que amarra a resposta da Woovi à nossa linha. Sem essa
     * checagem um webhook de outro merchant poderia liberar acesso.
     *
     * @return array<string, mixed>
     */
    public function retrieve(AnnualPayment $payment): array
    {
        if ($payment->woovi_correlation_id === null) {
            throw new UnexpectedValueException('Annual payment has no Woovi correlation id.');
        }

        /** @var array<string, mixed> $charge */
        $charge = $this->client->retrieveCharge($payment->woovi_correlation_id)['charge'] ?? [];

        if (($charge['correlationID'] ?? null) !== $payment->woovi_correlation_id) {
            throw new UnexpectedValueException('Woovi charge correlation id mismatch.');
        }

        return $charge;
    }
}
