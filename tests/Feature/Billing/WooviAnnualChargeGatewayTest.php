<?php

declare(strict_types=1);

use App\Contracts\Billing\AnnualChargeGateway;
use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\Woovi\WooviAnnualChargeGateway;
use App\Services\Billing\Woovi\WooviClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();

    $this->gateway = new WooviAnnualChargeGateway(new WooviClient('appid-woovi-sandbox', 'https://api.woovi-sandbox.test'));
    $this->account = Account::factory()->create(['name' => 'Estúdio Aurora']);
    $owner = User::factory()->create([
        'account_id' => $this->account->id,
        'name' => 'Estúdio Aurora',
        'email' => 'financeiro@aurora.test',
    ]);
    $this->account->update(['owner_id' => $owner->id]);
    $this->plan = Plan::query()->where('slug', 'querubim')->firstOrFail();

    $this->newPayment = fn (?Account $account = null, array $attributes = []): AnnualPayment => AnnualPayment::factory()->create(array_merge([
        'account_id' => ($account ?? $this->account)->id,
        'plan_id' => $this->plan->id,
        'amount_cents' => 39000,
    ], $attributes));

    $this->chargePayload = fn (string $correlationId, array $charge = []): array => [
        'charge' => array_merge([
            'identifier' => '127a26a450414064dd0950d2f8b8a7c148e',
            'correlationID' => $correlationId,
            'status' => 'ACTIVE',
            'value' => 39000,
            'type' => 'DYNAMIC',
            'paymentLinkID' => 'f5b43c31-7466-4313-aa4e-f840818912fd',
            'paymentLinkUrl' => 'https://api.woovi-sandbox.test/pay/9134e286',
            'qrCodeImage' => 'https://api.woovi-sandbox.test/pay/9134e286.png',
            'brCode' => '000201010212261060014br.gov.bcb.pix2584WOOVI',
        ], $charge),
        'correlationID' => $correlationId,
        'brCode' => '000201010212261060014br.gov.bcb.pix2584WOOVI',
    ];

    $this->fakeCharge = function (AnnualPayment $payment, array $charge = [], int $status = 200): void {
        Http::fake(['*' => Http::response(($this->chargePayload)($payment->id, $charge), $status, ['Content-Type' => 'application/json'])]);
    };

    $this->fakeRetrieval = function (AnnualPayment $payment, array $charge = []): void {
        $charge += [
            'correlationID' => $payment->woovi_correlation_id,
            'status' => 'ACTIVE',
            'paymentLinkUrl' => 'https://api.woovi-sandbox.test/pay/9134e286',
        ];

        // `false` drops the key entirely, so the response really omits it.
        if (($charge['paymentLinkUrl'] ?? null) === false) {
            unset($charge['paymentLinkUrl']);
        }

        Http::fake(['*' => Http::response(['charge' => $charge], 200, ['Content-Type' => 'application/json'])]);
    };
});

test('the annual payment uuid is the correlation id that ties the webhook back to our row', function (): void {
    $payment = ($this->newPayment)();

    ($this->fakeCharge)($payment);

    expect($this->gateway->createCharge($this->account, $this->plan, $payment))
        ->toBe('https://api.woovi-sandbox.test/pay/9134e286');

    Http::assertSent(function (Request $request) use ($payment): bool {
        expect($request->method())->toBe('POST');
        expect($request->url())->toBe('https://api.woovi-sandbox.test/api/v1/charge?return_existing=true');
        expect($request['correlationID'])->toBe($payment->id);
        expect($request['value'])->toBe(39000);
        expect($request['customer'])->toBe(['name' => 'Estúdio Aurora', 'email' => 'financeiro@aurora.test']);
        expect($request['additionalInfo'])->toBe([
            ['key' => 'annual_payment_id', 'value' => $payment->id],
            ['key' => 'plan', 'value' => 'querubim'],
            ['key' => 'method', 'value' => 'pix'],
        ]);

        return true;
    });

    $fresh = $payment->fresh();

    expect($fresh->woovi_correlation_id)->toBe($payment->id);
    expect($fresh->woovi_identifier)->toBe('127a26a450414064dd0950d2f8b8a7c148e');
});

test('a charge priced differently by woovi is refused and never persisted', function (): void {
    $payment = ($this->newPayment)();

    ($this->fakeCharge)($payment, ['value' => 39001]);

    expect(fn () => $this->gateway->createCharge($this->account, $this->plan, $payment))
        ->toThrow(UnexpectedValueException::class, 'Woovi charged a different amount than requested.');

    expect($payment->fresh()->woovi_correlation_id)->toBeNull();
});

test('an account without a billing email is refused before woovi is contacted', function (): void {
    $account = Account::factory()->create(['name' => 'Sem Faturamento']);
    $payment = ($this->newPayment)($account);

    expect($account->stripeEmail())->toBe('');

    expect(fn () => $this->gateway->createCharge($account, $this->plan, $payment))
        ->toThrow(RuntimeException::class, 'A billing email is required to charge a Pix.');

    Http::assertNothingSent();
});

test('the woovi charge status maps onto the annual checkout states', function (string $wooviStatus, string $expected) {
    $payment = ($this->newPayment)(null, ['woovi_correlation_id' => 'corr-woovi-1']);

    ($this->fakeRetrieval)($payment, ['status' => $wooviStatus]);

    expect($this->gateway->currentStatus($payment))->toBe($expected);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://api.woovi-sandbox.test/api/v1/charge/corr-woovi-1');
})->with([
    ['COMPLETED', AnnualChargeGateway::COMPLETED],
    ['EXPIRED', AnnualChargeGateway::EXPIRED],
    ['ACTIVE', AnnualChargeGateway::OPEN],
]);

test('a charge belonging to another merchant cannot be read as our status', function (): void {
    $payment = ($this->newPayment)(null, ['woovi_correlation_id' => 'corr-woovi-1']);

    ($this->fakeRetrieval)($payment, ['correlationID' => 'corr-de-outro-merchant']);

    expect(fn () => $this->gateway->currentStatus($payment))
        ->toThrow(UnexpectedValueException::class, 'Woovi charge correlation id mismatch.');

    Http::assertSentCount(1);
});

test('only an https pay url is handed to the payer', function (?string $url, ?string $expected) {
    $payment = ($this->newPayment)(null, ['woovi_correlation_id' => 'corr-woovi-1']);

    ($this->fakeRetrieval)($payment, ['paymentLinkUrl' => $url ?? false]);

    expect($this->gateway->payUrl($payment))->toBe($expected);
})->with([
    'https pay link' => ['https://api.woovi-sandbox.test/pay/9134e286', 'https://api.woovi-sandbox.test/pay/9134e286'],
    'plain http' => ['http://api.woovi-sandbox.test/pay/9134e286', null],
    'not a url' => ['javascript:alert(1)', null],
    'absent' => [null, null],
]);

test('refunding needs the correlation id woovi knows the charge by', function (): void {
    $payment = ($this->newPayment)();

    expect(fn () => $this->gateway->refund($payment))
        ->toThrow(UnexpectedValueException::class, 'Cannot refund a Woovi payment without a correlation id.');

    Http::assertNothingSent();
});

test('a refund posts the full amount under the correlation id', function (): void {
    $payment = ($this->newPayment)(null, ['woovi_correlation_id' => 'corr-woovi-1']);

    Http::fake(['*' => Http::response(['refund' => ['identifier' => 'r-1']], 200, ['Content-Type' => 'application/json'])]);

    $this->gateway->refund($payment);

    Http::assertSent(function (Request $request): bool {
        expect($request->method())->toBe('POST');
        expect($request->url())->toBe('https://api.woovi-sandbox.test/api/v1/charge/corr-woovi-1/refund');
        expect($request['value'])->toBe(39000);

        return true;
    });
});
