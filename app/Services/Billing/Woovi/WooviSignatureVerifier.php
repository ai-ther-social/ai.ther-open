<?php

declare(strict_types=1);

namespace App\Services\Billing\Woovi;

use RuntimeException;

/**
 * `x-webhook-signature` is RSA-SHA256 over the raw body, made with Woovi's
 * private key. The public endpoint returns a rotating set, so any key in it
 * is accepted. `x-openpix-signature` is HMAC-SHA1 of the same bytes and is
 * only checked when the header is actually present.
 */
final class WooviSignatureVerifier
{
    public function __construct(private readonly WooviPublicKeys $keys) {}

    public function verify(string $rawBody, string $signature, ?string $hmacSignature = null): bool
    {
        if (! $this->verifyRsaSignature($rawBody, $signature)) {
            return false;
        }

        return $this->verifyHmac($rawBody, $hmacSignature);
    }

    private function verifyRsaSignature(string $rawBody, string $signature): bool
    {
        $decoded = base64_decode($signature, true);

        if ($decoded === false || $decoded === '') {
            return false;
        }

        $candidates = $this->keys->keys();

        if ($candidates === []) {
            throw new RuntimeException(
                'No Woovi public key available, so webhook signatures cannot be verified. '
                .'Set WOOVI_WEBHOOK_PUBLIC_KEY or allow outbound access to /api/v1/webhook/public-keys.',
            );
        }

        foreach ($candidates as $publicKey) {
            if (openssl_pkey_get_public($publicKey) === false) {
                continue;
            }

            if (openssl_verify($rawBody, $decoded, $publicKey, OPENSSL_ALGO_SHA256) === 1) {
                return true;
            }
        }

        return false;
    }

    private function verifyHmac(string $rawBody, ?string $hmacSignature): bool
    {
        $secret = trim((string) config('woovi.webhook_hmac_secret'));

        if ($secret === '') {
            return true;
        }

        return $hmacSignature !== null
            && $hmacSignature !== ''
            && hash_equals(base64_encode(hash_hmac('sha1', $rawBody, $secret, true)), $hmacSignature);
    }
}
