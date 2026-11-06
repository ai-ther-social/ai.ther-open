<?php

declare(strict_types=1);

namespace App\Http\Middleware\App;

use App\Enums\Workspace\ContentLanguage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $available = config('languages.available');        $routeLocale = null;
        $userLocale = $request->user()?->locale?->value;
        $cookieLocale = $request->cookie('locale');
        $isValidUserLocale = is_string($userLocale) && array_key_exists($userLocale, $available);
        $isValidCookie = is_string($cookieLocale) && array_key_exists($cookieLocale, $available);
        $activeLocale = $routeLocale
            ?? ($isValidUserLocale ? $userLocale : ($isValidCookie ? $cookieLocale : config('languages.default')));
        $language = ContentLanguage::tryFrom($activeLocale) ?? ContentLanguage::DEFAULT;

        App::setLocale($activeLocale);
        View::share('htmlDir', $language->direction());

        $response = $next($request);

        // Passport OAuth errors return a raw Symfony Response (no withCookie()).
        // Attach via headers so both Illuminate and Symfony responses work.
        if ($routeLocale !== null) {
        } elseif (! $isValidCookie && $request->user() === null) {
            // Guests keep the choice across the login redirect chain; a signed
            // in user's stored locale is the authority, so no cookie is forced.
            $response->headers->setCookie(
                cookie()->forever('locale', config('languages.default'), '/', config('session.domain')),
            );
        }

        return $response;
    }
}
