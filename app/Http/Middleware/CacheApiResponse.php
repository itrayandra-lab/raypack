<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CacheApiResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->isMethod('GET')) {
            return $next($request);
        }

        if ($request->query('refresh') === '1') {
            return $next($request);
        }

        $cacheKey = 'api_cache_new' . md5($request->fullUrl());

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return response($cached['content'], $cached['status'])
                ->withHeaders($cached['headers']);
        }

        $response = $next($request);

        if ($response->isSuccessful()) {
            $content = $response->getContent();
            $status = $response->getStatusCode();
            $headers = $response->headers->all();

            Cache::put($cacheKey, [
                'content' => $content,
                'status' => $status,
                'headers' => $headers,
            ], 120);
        }

        return $response;
    }
}
