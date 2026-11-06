<?php

declare(strict_types=1);

$redirectDomains = trim((string) env('MCP_REDIRECT_DOMAINS', ''));

return [

    /*
    |--------------------------------------------------------------------------
    | Redirect Domains
    |--------------------------------------------------------------------------
    |
    | These domains are the domains that OAuth clients are permitted to use
    | for redirect URIs. Each domain should be specified with its scheme
    | and host. Domains not in this list will raise validation errors.
    |
    | An "*" may be used to allow all domains, but never ship it: any client
    | could then register a callback on a host it controls and receive the
    | authorization code. This list defaults to the application's own URL, so
    | set MCP_REDIRECT_DOMAINS to a comma-separated list (for example
    | "https://app.example.com,http://localhost") to allow other callbacks.
    | Desktop MCP clients (Cursor, VS Code, ...) need a localhost entry.
    |
    */

    'redirect_domains' => array_values(array_filter(array_map(
        'trim',
        explode(',', $redirectDomains !== '' ? $redirectDomains : (string) env('APP_URL', 'http://localhost')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Allowed Custom Schemes
    |--------------------------------------------------------------------------
    |
    | Native desktop OAuth clients like Cursor and VS Code use private-use URI
    | schemes (RFC 8252) for redirect callbacks instead of standard schemes
    | like HTTPS. Here, you may list which custom schemes you will allow.
    |
    */

    'custom_schemes' => [
        // 'claude',
        // 'cursor',
        // 'vscode',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization Server
    |--------------------------------------------------------------------------
    |
    | Here you may configure the OAuth authorization server issuer identifier
    | per RFC 8414. This value appears in your protected resource and auth
    | server metadata endpoints. When null, this defaults to `url('/')`.
    |
    */

    'authorization_server' => null,

];
