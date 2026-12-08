<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\SupportMcpToken;
use App\Support\Mcp\SupportMcpConfig;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSupportMcp
{
    public const string TOKEN_ATTRIBUTE = 'support_mcp_token';

    public function handle(Request $request, Closure $next): Response
    {
        if (! SupportMcpConfig::isEnabled()) {
            return response()->json([
                'message' => 'Support MCP server is currently disabled.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $plainTextToken = $request->bearerToken();

        if (! is_string($plainTextToken) || trim($plainTextToken) === '') {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], Response::HTTP_UNAUTHORIZED, [
                'WWW-Authenticate' => 'Bearer',
            ]);
        }

        $token = SupportMcpToken::findActiveByPlainText($plainTextToken);

        if (! $token instanceof SupportMcpToken) {
            return response()->json([
                'message' => 'Invalid or revoked Support MCP token.',
            ], Response::HTTP_UNAUTHORIZED, [
                'WWW-Authenticate' => 'Bearer',
            ]);
        }

        $token->touchLastUsed();
        $request->attributes->set(self::TOKEN_ATTRIBUTE, $token);

        return $next($request);
    }
}
