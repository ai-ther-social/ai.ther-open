<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LocaleCookie
{
    public static function attach(RedirectResponse $response, Request $request, string $locale): RedirectResponse
    {
        self::apply($response, $request, $locale);

        return $response;
    }

    public static function apply(Response $response, Request $request, string $locale): void
    {
        $sharedDomain = config('session.domain');

        if (is_string($sharedDomain) && $sharedDomain !== '') {
            $response->headers->clearCookie(
                'locale',
                '/',
                null,
                $request->isSecure(),
                true,
                config('session.same_site', 'lax'),
            );
        }

        $response->headers->setCookie(
            cookie()->forever('locale', $locale, '/', $sharedDomain),
        );
    }
}
