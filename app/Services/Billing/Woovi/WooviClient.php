<?php

declare(strict_types=1);

namespace App\Services\Billing\Woovi;

use App\Services\Billing\Woovi\Exception\WooviException;
use App\Services\Billing\Woovi\Exception\WooviRequestFailed;
use App\Services\Billing\Woovi\Exception\WooviUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Auth is the raw AppID in `Authorization` — no `Bearer` prefix. Sandbox and
 * production credentials are not interchangeable.
 *
 * Woovi has no `Idempotency-Key` header; idempotency comes from a stable
 * `correlationID` plus `?return_existing=true`. A new correlationID for the
 * same payment creates a second payable QR Code.
 */
class WooviClient
{
    public function __construct(
        private readonly string $appId,
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds = 20,
    ) {
        if ($this->appId === '' || $this->baseUrl === '') {
            throw new WooviUnavailable('Woovi is not configured.');
        }
    }

    /**
     * @param  array{name: string, email: string, taxID?: string, address?: array<string, string>}  $customer
     * @param  array<string, string>  $additionalInfo
     */
    public function createCharge(
        string $correlationId,
        int $valueCents,
        array $customer,
        string $comment,
        array $additionalInfo = [],
        ?int $expiresInSeconds = null,
        string $type = 'DYNAMIC',
    ): WooviCharge {
        $payload = [
            'correlationID' => $correlationId,
            'value' => $valueCents,
            'comment' => $comment,
            'customer' => $customer,
            'expiresIn' => $expiresInSeconds ?? (int) config('woovi.expires_in_seconds'),
            'additionalInfo' => collect($additionalInfo)
                ->map(fn (string $value, string $key): array => ['key' => $key, 'value' => $value])
                ->values()
                ->all(),
        ];

        if ($type !== 'DYNAMIC') {
            $payload['type'] = $type;
        }

        if (isset($customer['address'])) {
            $payload['customer']['address'] = $customer['address'];
        }

        try {
            $response = $this->request()->post('/api/v1/charge?return_existing=true', $payload);
        } catch (ConnectionException $exception) {
            throw $this->connectionFailure($exception);
        }

        return WooviCharge::fromPayload($this->decode($response));
    }

    /**
     * A refused or unresolvable connection never reached Woovi, so no charge
     * exists and the next provider can safely take over. A timeout after the
     * request went out is ambiguous: the charge may exist, and creating a
     * second one would leave the payer with two payable QR Codes.
     */
    private function connectionFailure(ConnectionException $exception): WooviException
    {
        $message = strtolower($exception->getMessage());
        $ambiguous = str_contains($message, 'timed out')
            || str_contains($message, 'timeout')
            || str_contains($message, 'operation timed out');

        return $ambiguous
            ? new WooviRequestFailed(
                'Woovi stopped responding, so it is unknown whether the charge was created. '.$exception->getMessage(),
                previous: $exception,
            )
            : new WooviUnavailable(
                'Woovi could not be reached. '.$exception->getMessage(),
                previous: $exception,
            );
    }

    /** @return array<string, mixed> */
    public function retrieveCharge(string $correlationId): array
    {
        return $this->decode($this->request()->get('/api/v1/charge/'.rawurlencode($correlationId)));
    }

    /**
     * Listing is the safety net for a webhook that never arrived. Callers walk
     * the pages with `$skip`; `value` is in cents, like every other amount.
     *
     * @return list<array{correlationID?: string, identifier?: string, status?: string, value?: int, paidAt?: string, expiresDate?: string, globalID?: string}>
     */
    public function listCharges(string $start, string $end, ?string $status = null, int $skip = 0, int $limit = 100): array
    {
        $query = ['start' => $start, 'end' => $end, 'skip' => $skip, 'limit' => $limit];

        if ($status !== null) {
            $query['status'] = $status;
        }

        $charges = $this->decode($this->request()->get('/api/v1/charge', $query))['charges'] ?? [];

        return array_values(array_filter($charges, is_array(...)));
    }

    /**
     * Cancela a cobrança. Woovi não emite webhook de cancelamento, então o
     * estado local precisa ser atualizado por quem chamou.
     */
    public function cancelCharge(string $correlationId): void
    {
        $this->decode($this->request()->delete('/api/v1/charge/'.rawurlencode($correlationId)));
    }

    public function refundCharge(string $correlationId, int $valueCents, string $comment): void
    {
        $this->decode($this->request()->post(
            '/api/v1/charge/'.rawurlencode($correlationId).'/refund',
            ['correlationID' => $correlationId, 'value' => $valueCents, 'comment' => $comment],
        ));
    }

    /** @return array<string, mixed> */
    public function listRefunds(string $correlationId): array
    {
        return $this->decode($this->request()->get('/api/v1/charge/'.rawurlencode($correlationId).'/refund'));
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withHeaders(['Authorization' => $this->appId, 'Accept' => 'application/json'])
            ->timeout($this->timeoutSeconds)
            // Transport and 5xx only; a 4xx is Woovi's decision and retrying
            // it just burns the documented 10 requests/second budget.
            // `$throw = false` keeps the response intact so `decode()` owns the message.
            ->retry(
                2,
                200,
                fn (\Throwable $e): bool => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()),
                throw: false,
            );
    }

    /** @return array<string, mixed> */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            $message = $this->errorMessage($response);
            $lower = mb_strtolower($message);

            // 502/503/504 mean the edge never reached Woovi's application, so
            // no charge was created. A 500 is not safe to assume either way.
            if (str_contains($lower, 'woovi rejected the credential')
                || in_array($response->status(), [502, 503, 504], true)) {
                throw new WooviUnavailable($message);
            }

            throw new WooviRequestFailed($message);
        }

        /** @var array<string, mixed>|null $decoded */
        $decoded = $response->json();

        if (! is_array($decoded)) {
            throw new WooviRequestFailed('Woovi returned a malformed JSON payload.');
        }

        return $decoded;
    }

    private function errorMessage(Response $response): string
    {
        /** @var array<string, mixed> $json */
        $json = $response->json() ?? [];

        $message = $json['error'] ?? data_get($json, 'errors.0.message') ?? 'unknown error';

        if (str_contains(mb_strtolower((string) $message), 'appid')) {
            return "Woovi rejected the credential ({$response->status()}). Check WOOVI_APP_ID matches {$this->baseUrl}.";
        }

        return "Woovi request failed ({$response->status()}): {$message}";
    }
}
