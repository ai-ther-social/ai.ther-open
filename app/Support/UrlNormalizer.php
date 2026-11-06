<?php

declare(strict_types=1);

namespace App\Support;

final class UrlNormalizer
{
    public static function withDefaultScheme(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $url = trim($value);

        if ($url === '' || preg_match('~^[a-z][a-z0-9+.-]*://~i', $url) === 1) {
            return $url;
        }

        // `person@example.com` is an email, not a scheme-less host. Prepending
        // `https://` would fabricate `https://person@example.com` and let it
        // pass a `url:http,https` rule, so leave it for validation to reject.
        if (filter_var($url, FILTER_VALIDATE_EMAIL) !== false) {
            return $url;
        }

        return 'https://'.ltrim($url, '/');
    }
}
