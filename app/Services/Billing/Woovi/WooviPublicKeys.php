<?php

declare(strict_types=1);

namespace App\Services\Billing\Woovi;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Woovi rotates its signing key, so a single key in the environment silently
 * breaks every delivery the day they rotate. The public endpoint returns the
 * whole set; we accept any of them and only refresh hourly.
 *
 * On fetch failure we keep using the cached keys, and the configured key as a
 * last resort, rather than rejecting the webhook.
 */
class WooviPublicKeys
{
    private const CACHE_KEY = 'woovi:webhook-public-keys';

    private const TTL_SECONDS = 3600;

    /** @return array<int, string> PEM keys */
    public function keys(): array
    {
        $configured = $this->configured();

        if ($configured !== []) {
            return $configured;
        }

        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $fetched = $this->fetch();

        if ($fetched === []) {
            return [];
        }

        Cache::put(self::CACHE_KEY, $fetched, self::TTL_SECONDS);

        return $fetched;
    }

    /** @return array<int, string> */
    private function fetch(): array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(10)
                ->get(rtrim((string) config('woovi.base_url'), '/').'/api/v1/webhook/public-keys');
        } catch (\Throwable $exception) {
            Log::warning('Woovi public key fetch failed.', ['message' => $exception->getMessage()]);

            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $keys = [];

        foreach ($response->json('public_keys') ?? [] as $entry) {
            $key = is_array($entry) ? ($entry['key'] ?? null) : null;

            if (is_string($key) && str_contains($key, '-----BEGIN')) {
                $keys[] = $key;
            }
        }

        return array_values(array_unique($keys));
    }

    /** @return array<int, string> */
    private function configured(): array
    {
        $configured = trim((string) config('woovi.webhook_public_key'));

        if ($configured === '') {
            return [];
        }

        return [str_contains($configured, '-----BEGIN') ? $configured : (base64_decode($configured, true) ?: '')];
    }
}
