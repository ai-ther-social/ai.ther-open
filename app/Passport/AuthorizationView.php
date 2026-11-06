<?php

declare(strict_types=1);

namespace App\Passport;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\Client;

class AuthorizationView
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public function __invoke(array $parameters): Response
    {
        $user = data_get($parameters, 'user');
        $workspaces = $user instanceof User
            ? $user->accountWorkspaces()->orderBy('name')->get()
            : collect();

        $redirectUri = $this->resolveRedirectUri($parameters);

        return Inertia::render('mcp/Authorize', [
            'client' => [
                'id' => data_get($parameters, 'client.id'),
                'name' => data_get($parameters, 'client.name'),
            ],
            'user' => [
                'email' => data_get($parameters, 'user.email'),
            ],
            'workspaces' => $workspaces->map->only(['id', 'name'])->values(),
            'selectedWorkspaceId' => $workspaces->firstWhere(
                'id',
                $user instanceof User ? $user->current_workspace_id : null,
            )?->id ?? $workspaces->first()?->id ?? '',
            'scopes' => collect(data_get($parameters, 'scopes', []))->map->toArray()->values(),
            'authToken' => data_get($parameters, 'authToken'),
            'state' => data_get($parameters, 'request.state', ''),
            'redirectUri' => $redirectUri,
            'redirectHost' => $this->redirectHost($redirectUri),
        ]);
    }

    /**
     * Resolve the destination the authorization code will be sent to.
     *
     * Passport has already validated the request's redirect_uri against the
     * client's registered URIs, but intersect again so only a registered URI
     * can ever be shown on the consent screen. When the client registered a
     * single URI, OAuth allows omitting it from the request.
     *
     * @param  array<string, mixed>  $parameters
     */
    private function resolveRedirectUri(array $parameters): ?string
    {
        $client = data_get($parameters, 'client');

        $registered = $client instanceof Client && is_array($client->redirect_uris)
            ? array_values(array_filter($client->redirect_uris, 'is_string'))
            : [];

        $request = data_get($parameters, 'request');
        $requested = $request instanceof Request ? $request->query('redirect_uri') : null;

        if (is_string($requested) && in_array($requested, $registered, true)) {
            return $requested;
        }

        return $registered[0] ?? null;
    }

    private function redirectHost(?string $redirectUri): ?string
    {
        if ($redirectUri === null) {
            return null;
        }

        $host = parse_url($redirectUri, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : null;
    }
}
