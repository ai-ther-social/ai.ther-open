<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\AnnualPayment;
use App\Models\Plan;
use App\Services\Billing\Woovi\WooviClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();

    config([
        'woovi.app_id' => 'appid-woovi-sandbox',
        'woovi.base_url' => 'https://api.woovi-sandbox.test',
    ]);

    $this->account = Account::factory()->create();
    $this->plan = Plan::query()->where('slug', 'querubim')->firstOrFail();

    $this->payment = fn (string $correlationId, array $attributes = []): AnnualPayment => AnnualPayment::factory()->create(array_merge([
        'account_id' => $this->account->id,
        'plan_id' => $this->plan->id,
        'amount_cents' => 39000,
        'provider' => AnnualPayment::PROVIDER_WOOVI,
        'woovi_correlation_id' => $correlationId,
    ], $attributes));

    $this->remoteCharge = fn (string $correlationId, string $status, array $charge = []): array => [
        'charge' => array_merge([
            'correlationID' => $correlationId,
            'identifier' => '127a26a450414064dd0950d2f8b8a7c148e',
            'status' => $status,
            'value' => 39000,
            'type' => 'DYNAMIC',
        ], $charge),
    ];
});

test('it settles a pending payment whose webhook was lost', function (): void {
    $payment = ($this->payment)('corr-lost-webhook', ['status' => 'pending']);

    Http::fake([
        'api.woovi-sandbox.test/api/v1/charge/*' => Http::response(
            ($this->remoteCharge)('corr-lost-webhook', 'COMPLETED', ['paidAt' => '2026-10-11T00:52:57.155Z']),
        ),
    ]);

    $this->artisan('woovi:reconcile')->assertSuccessful()->expectsOutputToContain('1 settled, 0 expired');

    $payment->refresh();

    expect($payment->status)->toBe('paid')
        ->and($payment->paid_at)->not->toBeNull()
        ->and($payment->access_ends_at)->not->toBeNull()
        ->and($this->account->fresh()->plan_id)->toBe($this->plan->id);
});

test('it settles a payment the webhook marked failed but the provider completed', function (): void {
    $payment = ($this->payment)('corr-failed-local', ['status' => 'failed']);

    Http::fake([
        'api.woovi-sandbox.test/api/v1/charge/*' => Http::response(
            ($this->remoteCharge)('corr-failed-local', 'COMPLETED'),
        ),
    ]);

    $this->artisan('woovi:reconcile')->assertSuccessful();

    expect($payment->fresh()->status)->toBe('paid');
});

test('it expires a pending payment the provider expired', function (): void {
    $payment = ($this->payment)('corr-remote-expired', ['status' => 'pending']);

    Http::fake([
        'api.woovi-sandbox.test/api/v1/charge/*' => Http::response(
            ($this->remoteCharge)('corr-remote-expired', 'EXPIRED', ['expiresDate' => '2026-10-11T00:52:57.155Z']),
        ),
    ]);

    $this->artisan('woovi:reconcile')->assertSuccessful()->expectsOutputToContain('0 settled, 1 expired');

    expect($payment->fresh()->status)->toBe('expired');
});

test('it leaves a charge the provider still considers active alone', function (): void {
    $payment = ($this->payment)('corr-still-active', ['status' => 'pending']);

    Http::fake([
        'api.woovi-sandbox.test/api/v1/charge/*' => Http::response(
            ($this->remoteCharge)('corr-still-active', 'ACTIVE'),
        ),
    ]);

    $this->artisan('woovi:reconcile')->assertSuccessful()->expectsOutputToContain('1 unchanged, 0 errors');

    expect($payment->fresh()->status)->toBe('pending');
});

test('it never touches a payment already settled or refunded', function (): void {
    $paid = ($this->payment)('corr-already-paid', ['status' => 'paid']);
    $refunded = ($this->payment)('corr-already-refunded', ['status' => 'refunded']);

    Http::fake([
        'api.woovi-sandbox.test/api/v1/charge/*' => Http::response([], 404),
    ]);

    $this->artisan('woovi:reconcile')->assertSuccessful()->expectsOutputToContain('0 settled, 0 expired, 0 unchanged, 0 errors');

    Http::assertNothingSent();

    expect($paid->fresh()->status)->toBe('paid')
        ->and($refunded->fresh()->status)->toBe('refunded');
});

test('it leaves an expired payment expired even when the provider completed it', function (): void {
    $payment = ($this->payment)('corr-expired-then-paid', ['status' => 'expired']);

    Http::fake([
        'api.woovi-sandbox.test/api/v1/charge/*' => Http::response(
            ($this->remoteCharge)('corr-expired-then-paid', 'COMPLETED'),
        ),
    ]);

    $this->artisan('woovi:reconcile')->assertSuccessful();

    expect($payment->fresh()->status)->toBe('expired');
});

test('a dry run reports the drift without settling it', function (): void {
    $payment = ($this->payment)('corr-dry-run', ['status' => 'pending']);

    Http::fake([
        'api.woovi-sandbox.test/api/v1/charge/*' => Http::response(
            ($this->remoteCharge)('corr-dry-run', 'COMPLETED'),
        ),
    ]);

    $this->artisan('woovi:reconcile', ['--dry-run' => true])->assertSuccessful()->expectsOutputToContain('1 settled');

    expect($payment->fresh()->status)->toBe('pending');
});

test('a single failing payment does not abort the batch', function (): void {
    $broken = ($this->payment)('corr-broken', ['status' => 'pending']);
    $recoverable = ($this->payment)('corr-recoverable', ['status' => 'pending']);

    Http::fake([
        'api.woovi-sandbox.test/api/v1/charge/corr-broken' => Http::response(['error' => 'boom'], 500),
        'api.woovi-sandbox.test/api/v1/charge/corr-recoverable' => Http::response(
            ($this->remoteCharge)('corr-recoverable', 'COMPLETED'),
        ),
    ]);

    $this->artisan('woovi:reconcile')->assertSuccessful()->expectsOutputToContain('1 settled, 0 expired, 0 unchanged, 1 errors');

    expect($broken->fresh()->status)->toBe('pending')
        ->and($recoverable->fresh()->status)->toBe('paid');
});

test('it ignores payments older than the window and payments from another provider', function (): void {
    ($this->payment)('corr-outside-window', ['status' => 'pending', 'updated_at' => now()->subDays(5), 'created_at' => now()->subDays(5)]);
    ($this->payment)('corr-other-provider', ['status' => 'pending', 'provider' => AnnualPayment::PROVIDER_STRIPE, 'woovi_correlation_id' => null]);

    Http::fake();

    $this->artisan('woovi:reconcile')->assertSuccessful()->expectsOutputToContain('0 settled, 0 expired, 0 unchanged, 0 errors');

    Http::assertNothingSent();
});

test('it fails loudly when Woovi is not configured', function (): void {
    config(['woovi.app_id' => null]);

    $this->artisan('woovi:reconcile')->assertFailed()->expectsOutputToContain('Woovi is not configured');
});

test('the charge listing walks pages and returns the decoded charges', function (): void {
    $client = app(WooviClient::class);

    Http::fake([
        'api.woovi-sandbox.test/api/v1/charge?*' => Http::response([
            'pageInfo' => ['skip' => 100, 'limit' => 100, 'hasNextPage' => false, 'hasPreviousPage' => true],
            'charges' => [
                ['correlationID' => 'corr-1', 'identifier' => 'abc', 'status' => 'COMPLETED', 'value' => 89000, 'paidAt' => '2026-10-11T00:52:57.155Z'],
                ['correlationID' => 'corr-2', 'status' => 'ACTIVE', 'value' => 89000],
            ],
        ]),
    ]);

    $charges = $client->listCharges('2026-10-09T00:00:00Z', '2026-10-11T00:00:00Z', 'COMPLETED', 100, 100);

    expect($charges)->toHaveCount(2)
        ->and($charges[0]['correlationID'])->toBe('corr-1')
        ->and($charges[0]['value'])->toBe(89000)
        ->and($charges[1]['status'])->toBe('ACTIVE');

    Http::assertSent(function (Request $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return str_starts_with($request->url(), 'https://api.woovi-sandbox.test/api/v1/charge?')
            && ($query['start'] ?? null) === '2026-10-09T00:00:00Z'
            && ($query['end'] ?? null) === '2026-10-11T00:00:00Z'
            && ($query['status'] ?? null) === 'COMPLETED'
            && ($query['skip'] ?? null) === '100'
            && ($query['limit'] ?? null) === '100'
            && $request->hasHeader('Authorization', 'appid-woovi-sandbox');
    });
});
