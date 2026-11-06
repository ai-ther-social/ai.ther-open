<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\Woovi\Exception\WooviRequestFailed;
use App\Services\Billing\Woovi\Exception\WooviUnavailable;
use App\Support\Billing\AnnualCheckout;
use Illuminate\Http\Client\ConnectionException;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;

beforeEach(function (): void {
    config([
        'trypost.self_hosted' => false,
        'trypost.billing.annual_manual_checkout' => true,
        'cashier.secret' => 'sk_test_local_only',
        'woovi.app_id' => 'test-app-id',
        'woovi.base_url' => 'https://api.woovi.test',
    ]);
    $this->account = Account::factory()->create(['stripe_id' => 'cus_fallback_test']);
    $this->user = User::factory()->create(['account_id' => $this->account->id]);
    $this->account->update(['owner_id' => $this->user->id]);
    $this->plan = Plan::query()->where('slug', 'querubim')->firstOrFail();
    $this->plan->update(['annual_price_cents' => 39000, 'stripe_yearly_price_id' => 'price_yearly']);

    $this->stripeCalls = [];
    $requests = &$this->stripeCalls;
    ApiRequestor::setHttpClient(new class($requests) implements ClientInterface
    {
        public function __construct(public array &$requests) {}

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
        {
            $this->requests[] = [$method, $absUrl, $params];

            return [json_encode([
                'id' => 'cs_stripe_fallback', 'object' => 'checkout.session',
                'status' => 'open', 'url' => 'https://checkout.stripe.test/fallback',
            ]), 200, ['Request-Id' => 'req_fallback']];
        }
    });
});

afterEach(function (): void {
    ApiRequestor::setHttpClient(new CurlClient);
});

function startAnnual(string $method = 'pix'): string
{
    return app(AnnualCheckout::class)->start(test()->account, test()->plan, $method);
}

test('the provider list defaults to Stripe alone', function (): void {
    expect(config('trypost.billing.annual_providers'))->toBe(['stripe']);
});

test('Woovi going down on 503 falls back to Stripe', function (): void {
    config(['trypost.billing.annual_providers' => ['woovi', 'stripe']]);
    Http::fake(['api.woovi.test/*' => Http::response(['data' => null], 503)]);

    expect(startAnnual())->toBe('https://checkout.stripe.test/fallback');

    expect($this->account->annualPayments()->sole()->provider)->toBe(AnnualPayment::PROVIDER_STRIPE);
});

test('a rejected Woovi credential falls back to Stripe', function (): void {
    config(['trypost.billing.annual_providers' => ['woovi', 'stripe']]);
    Http::fake(['api.woovi.test/*' => Http::response(
        ['data' => null, 'errors' => [['message' => 'appID inválido']]], 401,
    )]);

    expect(startAnnual())->toBe('https://checkout.stripe.test/fallback');
});

test('an unreachable Woovi host falls back to Stripe', function (): void {
    config(['trypost.billing.annual_providers' => ['woovi', 'stripe']]);
    Http::fake(fn () => throw new ConnectionException('Could not resolve host: api.woovi.test'));

    expect(startAnnual())->toBe('https://checkout.stripe.test/fallback');
});

test('boleto without a billing address falls back to Stripe', function (): void {
    config(['trypost.billing.annual_providers' => ['woovi', 'stripe']]);
    Http::fake();

    expect(startAnnual('boleto'))->toBe('https://checkout.stripe.test/fallback');

    Http::assertNothingSent();

    $payment = $this->account->annualPayments()->sole();
    expect($payment->method)->toBe('boleto')
        ->and($payment->provider)->toBe(AnnualPayment::PROVIDER_STRIPE);
});

test('boleto with a complete billing address is issued by Woovi', function (): void {
    config(['trypost.billing.annual_providers' => ['woovi', 'stripe']]);
    $this->account->forceFill([
        'billing_tax_id' => '52998224725',
        'billing_zipcode' => '01310100',
        'billing_street' => 'Avenida Paulista',
        'billing_number' => '1000',
        'billing_neighborhood' => 'Bela Vista',
        'billing_city' => 'São Paulo',
        'billing_state' => 'SP',
    ])->save();
    $this->account->refresh();
    expect($this->account->hasCompleteBillingAddress())->toBeTrue();
    Http::fake(['*woovi*' => Http::response([
        'charge' => [
            'correlationID' => 'corr-boleto', 'identifier' => 'abc123',
            'status' => 'ACTIVE', 'value' => 39000,
            'paymentLinkUrl' => 'https://woovi.test/pay/boleto',
        ],
        'correlationID' => 'corr-boleto',
        'brCode' => '0002010102',
    ], 200)]);

    expect(startAnnual('boleto'))->toBe('https://woovi.test/pay/boleto');

    Http::assertSent(fn ($request) => $request->data()['type'] === 'BOLETO'
        && $request->data()['customer']['taxID'] === '52998224725'
        && $request->data()['customer']['address']['zipcode'] === '01310100');

    $payment = $this->account->annualPayments()->sole();
    expect($payment->provider)->toBe(AnnualPayment::PROVIDER_WOOVI);
});

test('an ambiguous Woovi timeout never falls back, because a second charge would be payable', function (): void {
    config(['trypost.billing.annual_providers' => ['woovi', 'stripe']]);
    Http::fake(fn () => throw new ConnectionException('Operation timed out after 20001 milliseconds'));

    expect(fn () => startAnnual())->toThrow(WooviRequestFailed::class);

    expect($this->stripeCalls)->toBe([]);
});

test('with Woovi alone there is nowhere to fall back to and the failure surfaces', function (): void {
    config(['trypost.billing.annual_providers' => ['woovi']]);
    Http::fake(['api.woovi.test/*' => Http::response(['data' => null], 503)]);

    expect(fn () => startAnnual())->toThrow(WooviUnavailable::class);
});

test('Woovi is never called when Stripe is the only configured provider', function (): void {
    Http::fake();

    expect(startAnnual())->toBe('https://checkout.stripe.test/fallback');

    Http::assertNothingSent();
});
