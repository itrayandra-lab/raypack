<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $apiKey = $request->query('key') ?? $request->header('X-API-Key');
        
        if (!$apiKey || $apiKey !== config('app.api_access_key')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - Invalid API Key'
            ], 401);
        }

        return $next($request);
    }
}
