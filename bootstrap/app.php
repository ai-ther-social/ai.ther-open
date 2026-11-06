<?php

declare(strict_types=1);

use App\Http\Middleware\Api\LoadWorkspaceFromToken;
use App\Http\Middleware\App\AddSecurityHeaders;
use App\Http\Middleware\App\CaptureOffer;
use App\Http\Middleware\App\EnsureRegistrationEnabled;
use App\Http\Middleware\App\HandleInertiaRequests;
use App\Http\Middleware\App\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use League\OAuth2\Server\Exception\OAuthServerException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trusted proxies come from `config/trustedproxy.php` (Laravel's
        // TrustProxies reads that key), so `TRUSTED_PROXIES` still wins and
        // the default stays the Cloudflare edge ranges plus the private
        // networks our reverse proxy lives on. Never `'*'` in code: trusting
        // every proxy lets a direct caller spoof X-Forwarded-For past the
        // per-IP throttles.
        $middleware->redirectUsersTo(fn () => route('app.home'));

        $middleware->encryptCookies(except: ['sidebar_state', 'locale']);

        $middleware->web(append: [
            SetLocale::class,
            CaptureOffer::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            AddSecurityHeaders::class,
        ]);

        $middleware->alias([
            'workspace.token' => LoadWorkspaceFromToken::class,
            'registration.enabled' => EnsureRegistrationEnabled::class,
        ]);

        $middleware->preventRequestForgery(except: [
            'stripe/*',
            'telegram/webhook',
            'webhooks/woovi',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e): bool => $request->is('api/*') || $request->expectsJson());

        $exceptions->dontReportWhen(function (Throwable $e) {
            return $e instanceof OAuthServerException && $e->getHttpStatusCode() < 500;
        });

        $exceptions->renderable(function (TooManyRequestsHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $retryAfter = $e->getHeaders()['Retry-After'] ?? null;
                $message = $retryAfter
                    ? "Rate limit exceeded. Please retry after {$retryAfter} seconds."
                    : 'Rate limit exceeded. Please try again later.';

                return response()->json([
                    'name' => 'rate_limit_exceeded',
                    'message' => $message,
                ], 429)->withHeaders($e->getHeaders());
            }
        });

        $exceptions->render(function (DomainException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        });

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            // API clients always get JSON, even without an Accept header — a
            // multipart upload must not be answered with an HTML error page.
            if ($request->is('api/*') || $request->expectsJson() || ! in_array($response->getStatusCode(), [403, 404, 500, 503], true)) {
                return $response;
            }

            return Inertia::render('ErrorPage', [
                'status' => $response->getStatusCode(),
            ])->toResponse($request)->setStatusCode($response->getStatusCode());
        });
    })->create();
