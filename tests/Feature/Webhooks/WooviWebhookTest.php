<?php

declare(strict_types=1);

use App\Jobs\Billing\ProcessWooviChargeEvent;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;

/**
 * Every delivery is signed over the exact bytes Woovi sent, so the tests sign the
 * raw string they hand to the server instead of an array that would be re-encoded.
 */
beforeEach(function (): void {
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $this->privateKey);

    config([
        'woovi.webhook_public_key' => openssl_pkey_get_details($key)['key'],
        'woovi.webhook_hmac_secret' => null,
    ]);

    $this->sign = function (string $rawBody): string {
        openssl_sign($rawBody, $signature, $this->privateKey, OPENSSL_ALGO_SHA256);

        return base64_encode($signature);
    };

    $this->deliver = fn (string $rawBody, array $headers = []) => $this->call(
        'POST',
        '/webhooks/woovi',
        [],
        [],
        [],
        array_merge(['CONTENT_TYPE' => 'application/json'], $headers),
        $rawBody,
    );

    $this->chargeEvent = static fn (string $event, string $correlationId, string $status = 'COMPLETED'): string => json_encode([
        'event' => $event,
        'charge' => ['correlationID' => $correlationId, 'status' => $status, 'value' => 39000],
        'pix' => ['endToEndId' => 'E2026010120200101010123abc'],
    ]);
});

test('a correctly signed charge event is acknowledged and queued', function (): void {
    Bus::fake([ProcessWooviChargeEvent::class]);

    $rawBody = ($this->chargeEvent)('OPENPIX:CHARGE_COMPLETED', 'corr-1');

    ($this->deliver)($rawBody, ['HTTP_X_WEBHOOK_SIGNATURE' => ($this->sign)($rawBody)])->assertOk();

    Bus::assertDispatched(
        ProcessWooviChargeEvent::class,
        fn (ProcessWooviChargeEvent $job): bool => $job->event === 'OPENPIX:CHARGE_COMPLETED'
            && $job->payload['charge']['correlationID'] === 'corr-1',
    );
});

test('the signature must cover the raw body bytes', function (): void {
    Bus::fake([ProcessWooviChargeEvent::class]);

    $signed = ($this->chargeEvent)('OPENPIX:CHARGE_COMPLETED', 'corr-1');
    $reencoded = json_encode(json_decode($signed, true), JSON_PRETTY_PRINT);

    ($this->deliver)($reencoded, ['HTTP_X_WEBHOOK_SIGNATURE' => ($this->sign)($signed)])->assertUnauthorized();

    Bus::assertNotDispatched(ProcessWooviChargeEvent::class);
});

test('a delivery without a valid signature is refused', function (): void {
    Bus::fake([ProcessWooviChargeEvent::class]);

    $rawBody = ($this->chargeEvent)('OPENPIX:CHARGE_COMPLETED', 'corr-1');

    ($this->deliver)($rawBody)->assertUnauthorized();
    ($this->deliver)($rawBody, ['HTTP_X_WEBHOOK_SIGNATURE' => base64_encode('not a signature')])->assertUnauthorized();

    Bus::assertNotDispatched(ProcessWooviChargeEvent::class);
});

test('the signature is verified against the woovi public key, not just any key', function (): void {
    config(['woovi.webhook_public_key' => openssl_pkey_get_details(openssl_pkey_new([
        'private_key_bits' => 2048,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]))['key']]);

    $rawBody = ($this->chargeEvent)('OPENPIX:CHARGE_COMPLETED', 'corr-1');

    ($this->deliver)($rawBody, ['HTTP_X_WEBHOOK_SIGNATURE' => ($this->sign)($rawBody)])->assertUnauthorized();
});

test('a missing public key fails loudly instead of accepting the delivery', function (): void {
    config(['woovi.webhook_public_key' => null]);
    Http::fake(['*' => Http::response(['public_keys' => []], 200)]);

    $rawBody = ($this->chargeEvent)('OPENPIX:CHARGE_COMPLETED', 'corr-1');

    $this->withoutExceptionHandling();

    expect(fn () => ($this->deliver)($rawBody, ['HTTP_X_WEBHOOK_SIGNATURE' => ($this->sign)($rawBody)]))
        ->toThrow(RuntimeException::class);
});

test('a configured hmac secret must also match', function (): void {
    config(['woovi.webhook_hmac_secret' => 'hmac-secret']);

    $rawBody = ($this->chargeEvent)('OPENPIX:CHARGE_COMPLETED', 'corr-1');
    $signature = ($this->sign)($rawBody);

    ($this->deliver)($rawBody, ['HTTP_X_WEBHOOK_SIGNATURE' => $signature])->assertUnauthorized();

    ($this->deliver)($rawBody, [
        'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        'HTTP_X_OPENPIX_SIGNATURE' => base64_encode(hash_hmac('sha1', 'another body', 'hmac-secret', true)),
    ])->assertUnauthorized();

    ($this->deliver)($rawBody, [
        'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        'HTTP_X_OPENPIX_SIGNATURE' => base64_encode(hash_hmac('sha1', $rawBody, 'hmac-secret', true)),
    ])->assertOk();
});

test('a body that is not json is refused', function (): void {
    $rawBody = 'not json';

    ($this->deliver)($rawBody, ['HTTP_X_WEBHOOK_SIGNATURE' => ($this->sign)($rawBody)])->assertBadRequest();
});

test('the registration handshake is acknowledged without queueing', function (): void {
    Bus::fake([ProcessWooviChargeEvent::class]);

    $rawBody = json_encode(['data_criacao' => '2024-01-23T20:32:14.429Z', 'event' => 'OPENPIX:CHARGE_COMPLETED']);

    ($this->deliver)($rawBody, ['HTTP_X_WEBHOOK_SIGNATURE' => ($this->sign)($rawBody)])->assertOk();

    Bus::assertNotDispatched(ProcessWooviChargeEvent::class);
});

test('an event we do not handle is acknowledged without queueing', function (): void {
    Bus::fake([ProcessWooviChargeEvent::class]);

    $rawBody = ($this->chargeEvent)('OPENPIX:CHARGE_CREATED', 'corr-1', 'ACTIVE');

    ($this->deliver)($rawBody, ['HTTP_X_WEBHOOK_SIGNATURE' => ($this->sign)($rawBody)])->assertOk();

    Bus::assertNotDispatched(ProcessWooviChargeEvent::class);
});

test('an expired charge event is queued', function (): void {
    Bus::fake([ProcessWooviChargeEvent::class]);

    $rawBody = ($this->chargeEvent)('OPENPIX:CHARGE_EXPIRED', 'corr-1', 'EXPIRED');

    ($this->deliver)($rawBody, ['HTTP_X_WEBHOOK_SIGNATURE' => ($this->sign)($rawBody)])->assertOk();

    Bus::assertDispatched(ProcessWooviChargeEvent::class);
});

test('the endpoint is exempt from request forgery prevention', function (): void {
    $middleware = new PreventRequestForgery($this->app, $this->app['encrypter']);

    expect($middleware->getExcludedPaths())->toContain('webhooks/woovi');
});
