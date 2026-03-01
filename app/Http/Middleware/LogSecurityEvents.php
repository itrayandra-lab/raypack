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

        // Log suspicious activities (SQL injection attempts, XSS attempts)
        $suspiciousPatterns = [
            'union\s+select',
            'select\s+from',
            '<script',
            'javascript:',
            'onerror\s*=',
            'onload\s*=',
            '\.\./\.\./\.\.',
        ];

        $requestData = json_encode($request->all());
        $fullUrl = $request->fullUrl();
        
        foreach ($suspiciousPatterns as $pattern) {
            if (@preg_match('/' . str_replace('/', '\/', $pattern) . '/i', $requestData) || 
                @preg_match('/' . str_replace('/', '\/', $pattern) . '/i', $fullUrl)) {
                Log::channel('security')->error('Aktivitas mencurigakan terdeteksi', [
                    'pattern' => $pattern,
                    'user_id' => auth()->id(),
                    'email' => auth()->user()?->email,
                    'url' => $fullUrl,
                    'method' => $request->method(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'request_data' => substr($requestData, 0, 500), // Limit to 500 chars
                    'timestamp' => now()->toDateTimeString(),
                ]);
                break;
            }
        }

        return $response;
    }
}
