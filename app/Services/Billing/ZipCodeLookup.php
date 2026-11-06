<?php

declare(strict_types=1);

namespace App\Services\Billing;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * CEP lookup is public and rate-limited upstream, so a short-lived cache keeps
 * a customer from hammering it while still resolving instantly on repeat.
 */
class ZipCodeLookup
{
    public const TIMEOUT_SECONDS = 8;

    public const TTL_SECONDS = 86400;

    /** @return array{zipcode: string, street: string, neighborhood: string, city: string, state: string}|null */
    public function lookup(string $zipcode): ?array
    {
        $digits = preg_replace('/\D/', '', $zipcode) ?? '';

        if (strlen($digits) !== 8) {
            return null;
        }

        return Cache::remember(
            'viacep:'.$digits,
            self::TTL_SECONDS,
            fn (): ?array => $this->fetch($digits),
        );
    }

    /** @return array{zipcode: string, street: string, neighborhood: string, city: string, state: string}|null */
    private function fetch(string $digits): ?array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->get("https://viacep.com.br/ws/{$digits}/json/");
        } catch (\Throwable $exception) {
            Log::warning('CEP lookup failed.', ['message' => $exception->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        /** @var array<string, mixed> $payload */
        $payload = $response->json() ?? [];

        if (($payload['erro'] ?? null) === true) {
            return null;
        }

        $street = is_string($payload['logradouro'] ?? null) ? $payload['logradouro'] : '';
        $neighborhood = is_string($payload['bairro'] ?? null) ? $payload['bairro'] : '';
        $city = is_string($payload['localidade'] ?? null) ? $payload['localidade'] : '';
        $state = is_string($payload['uf'] ?? null) ? $payload['uf'] : '';

        if ($city === '' || $state === '') {
            return null;
        }

        return [
            'zipcode' => $digits,
            'street' => $street,
            'neighborhood' => $neighborhood,
            'city' => $city,
            'state' => $state,
        ];
    }
}
