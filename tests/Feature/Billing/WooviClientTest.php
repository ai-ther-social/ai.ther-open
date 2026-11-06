<?php

declare(strict_types=1);

use App\Services\Billing\Woovi\Exception\WooviRequestFailed;
use App\Services\Billing\Woovi\Exception\WooviUnavailable;
use App\Services\Billing\Woovi\WooviCharge;
use App\Services\Billing\Woovi\WooviClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();

    $this->client = new WooviClient('appid-woovi-sandbox', 'https://api.woovi-sandbox.test');

    // Shape copied from the official /api/v1/charge response example.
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
            'expiresDate' => '2026-10-13T21:44:28.313Z',
            'expiresIn' => 259200,
            'brCode' => '000201010212261060014br.gov.bcb.pix2584WOOVI',
        ], $charge),
        'correlationID' => $correlationId,
        'brCode' => '000201010212261060014br.gov.bcb.pix2584WOOVI',
    ];

    $this->fakeCharge = function (array $charge = [], int $status = 200, string $correlationId = 'corr-1'): void {
        Http::fake(['*' => Http::response(($this->chargePayload)($correlationId, $charge), $status, ['Content-Type' => 'application/json'])]);
    };

    $this->createCharge = fn (): WooviCharge => ($this->client)->createCharge(
        'corr-1',
        39000,
        ['name' => 'Dan', 'email' => 'dan@example.com'],
        'Assinatura anual ai.ther',
        ['plan' => 'querubim', 'annual_payment_id' => 'ap-1'],
    );
});

test('the app id authenticates as a raw Authorization header with no Bearer prefix', function (): void {
    ($this->fakeCharge)();

    expect(($this->createCharge)())->toBeInstanceOf(WooviCharge::class);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'appid-woovi-sandbox'));
});

test('idempotency rides on return_existing because woovi has no Idempotency-Key header', function (): void {
    ($this->fakeCharge)();

    ($this->createCharge)();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://api.woovi-sandbox.test/api/v1/charge?return_existing=true'
        && ! $request->hasHeader('Idempotency-Key'));
});

test('the amount is sent in cents and additional info as key/value pairs', function (): void {
    ($this->fakeCharge)();

    $charge = ($this->createCharge)();

    Http::assertSent(function (Request $request): bool {
        expect($request['value'])->toBe(39000);
        expect($request['correlationID'])->toBe('corr-1');
        expect($request['expiresIn'])->toBe((int) config('woovi.expires_in_seconds'));
        expect($request['additionalInfo'])->toBe([
            ['key' => 'plan', 'value' => 'querubim'],
            ['key' => 'annual_payment_id', 'value' => 'ap-1'],
        ]);

        return true;
    });

    expect($charge->valueCents)->toBe(39000);
    expect($charge->correlationId)->toBe('corr-1');
    expect($charge->identifier)->toBe('127a26a450414064dd0950d2f8b8a7c148e');
});

test('a 400 surfaces the message woovi returned', function (): void {
    Http::fake(['*' => Http::response(
        ['error' => 'correlationID é obrigatório'],
        400,
        ['Content-Type' => 'application/json'],
    )]);

    expect(fn () => ($this->createCharge)())->toThrow(
        WooviRequestFailed::class,
        'Woovi request failed (400): correlationID é obrigatório',
    );
});

test('a rejected credential points at WOOVI_APP_ID and the environment it belongs to', function (): void {
    Http::fake(['*' => Http::response(
        ['data' => null, 'errors' => [['message' => 'appID inválido']]],
        401,
        ['Content-Type' => 'application/json'],
    )]);

    expect(fn () => ($this->createCharge)())->toThrow(
        WooviUnavailable::class,
        'Woovi rejected the credential (401). Check WOOVI_APP_ID matches https://api.woovi-sandbox.test.',
    );
});

test('a 4xx is woovi final and is never retried', function (): void {
    Http::fake(['*' => Http::response(
        ['error' => 'value deve ser maior que zero'],
        400,
        ['Content-Type' => 'application/json'],
    )]);

    expect(fn () => ($this->createCharge)())->toThrow(WooviRequestFailed::class);

    Http::assertSentCount(1);
});

test('a 5xx is retried once and then reported', function (): void {
    Http::fake(['*' => Http::response(
        ['error' => 'upstream unavailable'],
        500,
        ['Content-Type' => 'application/json'],
    )]);

    expect(fn () => ($this->createCharge)())->toThrow(
        WooviRequestFailed::class,
        'Woovi request failed (500): upstream unavailable',
    );

    Http::assertSentCount(2);
});

test('a gateway error never reached woovi so no charge exists and another provider may take over', function (): void {
    Http::fake(['*' => Http::response(
        ['error' => 'upstream unavailable'],
        503,
        ['Content-Type' => 'application/json'],
    )]);

    expect(fn () => ($this->createCharge)())->toThrow(
        WooviUnavailable::class,
        'Woovi request failed (503): upstream unavailable',
    );

    Http::assertSentCount(2);
});

test('a refused connection means no charge exists and another provider may take over', function (): void {
    $attempts = 0;

    Http::fake(function () use (&$attempts): never {
        $attempts++;

        throw new ConnectionException('Connection refused');
    });

    expect(fn () => ($this->createCharge)())->toThrow(
        WooviUnavailable::class,
        'Woovi could not be reached. Connection refused',
    );

    expect($attempts)->toBe(2);
});

test('a timeout is retried once and reported as an unknown charge state', function (): void {
    $attempts = 0;

    Http::fake(function () use (&$attempts): never {
        $attempts++;

        throw new ConnectionException('Connection timed out');
    });

    expect(fn () => ($this->createCharge)())->toThrow(
        WooviRequestFailed::class,
        'Woovi stopped responding, so it is unknown whether the charge was created. Connection timed out',
    );

    expect($attempts)->toBe(2);
});
