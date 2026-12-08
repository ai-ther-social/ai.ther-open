<?php

declare(strict_types=1);

use App\Http\Middleware\AuthenticateSupportMcp;
use App\Http\Middleware\Mcp\AuthenticateMcp;
use App\Http\Middleware\Mcp\ChallengeChatGptToolCalls;
use App\Http\Middleware\Mcp\LoadMcpWorkspace;
use App\Mcp\Servers\SupportServer;
use App\Mcp\Servers\TryPostServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Route::middleware('throttle:mcp-oauth')->group(fn () => Mcp::oauthRoutes());

Mcp::web('/mcp/trypost', TryPostServer::class)
    ->middleware([ChallengeChatGptToolCalls::class, AuthenticateMcp::class.':api', LoadMcpWorkspace::class, 'throttle:mcp'])
    ->name('mcp.trypost');

Mcp::web('/mcp/support', SupportServer::class)
    ->middleware([AuthenticateSupportMcp::class, 'throttle:120,1'])
    ->name('mcp.support');
