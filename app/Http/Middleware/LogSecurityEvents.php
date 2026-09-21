<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogSecurityEvents
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip static assets (CSS/JS/images/fonts) - tidak perlu diskam & hindari beban berlebih
        $path = $request->getPathInfo();
        if (preg_match('/\.(?:css|js|mjs|map|png|jpe?g|gif|svg|webp|avif|ico|woff2?|ttf|eot|otf|txt|pdf|mp4|webm)$/i', $path)) {
            return $next($request);
        }

        $response = $next($request);

        // Log 403 Forbidden (Unauthorized access attempts)
        if ($response->getStatusCode() === 403) {
            Log::channel('security')->warning('Akses ditolak - 403 Forbidden', [
                'user_id' => auth()->id(),
                'email' => auth()->user()?->email,
                'name' => auth()->user()?->name,
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toDateTimeString(),
            ]);
        }

        // Log 401 Unauthorized (Unauthenticated access attempts)
        if ($response->getStatusCode() === 401) {
            Log::channel('security')->warning('Akses tidak terautentikasi - 401 Unauthorized', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toDateTimeString(),
            ]);
        }

        return $response;
    }
}
