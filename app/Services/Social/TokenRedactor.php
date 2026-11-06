<?php

declare(strict_types=1);

namespace App\Services\Social;

/**
 * Strips OAuth tokens from raw HTTP bodies before they hit logs or
 * exception messages. Centralizes the regex patterns so they evolve in
 * one place — adding a new token format (e.g. provider-specific) means
 * extending this list, not hunting through the codebase.
 */
class TokenRedactor
{
    /**
     * @param  array<string|int, mixed>  $context
     * @return array<string|int, mixed>
     */
    public static function redactArray(array $context): array
    {
        foreach ($context as $key => $value) {
            if (is_string($key) && preg_match('/(?:access|refresh)_token|client_secret|api_key|authorization|password|secret|token/i', $key)) {
                $context[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $context[$key] = self::redactArray($value);
            } elseif (is_string($value)) {
                $context[$key] = self::redact($value);
            }
        }

        return $context;
    }

    public static function redact(?string $body): ?string
    {
        if ($body === null) {
            return null;
        }

        return preg_replace(
            [
                '/(^|[?&\s])((?:access|refresh)_token|client_secret|api_key|code|password|secret|token)=([^&\s]+)/i',
                '/("(?:access_token|refresh_token|client_secret|api_key|accessJwt|refreshJwt|token|password|secret)"\s*:\s*")([^"]+)(")/i',
                '/\b(Bearer|OAuth|Basic|Client-ID)\s+\S+/i',
                '/\/bot[^\/\s?]+/i',
            ],
            [
                '$1$2=[REDACTED]',
                '$1[REDACTED]$3',
                '$1 [REDACTED]',
                '/bot[REDACTED]',
            ],
            $body
        );
    }
}
