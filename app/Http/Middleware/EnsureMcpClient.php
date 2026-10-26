<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMcpClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if (! $user->is_active) {
            abort(403, 'User account is inactive.');
        }

        $token = method_exists($user, 'token') ? $user->token() : null;

        if (! $token) {
            abort(403, 'A valid OAuth access token is required.');
        }

        if (! $token->can('mcp:use')) {
            abort(403, 'The access token is missing the mcp:use scope.');
        }

        $allowedClientIds = config('mcp.allowed_client_ids', []);

        if ($allowedClientIds !== [] && ! in_array((string) $token->client_id, $allowedClientIds, true)) {
            abort(403, 'This OAuth client is not allowed to access the MCP server.');
        }

        return $next($request);
    }
}
