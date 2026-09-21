<?php

namespace App\Http\Middleware;

use App\Mail\GeneralEmail;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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

        // Log and block suspicious activities (SQL injection attempts, XSS attempts)
        // BEFORE the request is forwarded to the controller.
        $suspiciousPatterns = [
            // SQL Injection (classic & blind)
            'union\s+select',
            'union\s+all\s+select',
            'select\s+from',
            'insert\s+into',
            'update\s+\w+\s+set',
            'delete\s+from',
            'drop\s+table',
            'truncate\s+table',
            'alter\s+table',
            'create\s+table',
            'information_schema',
            'load_file\s*\(',
            'into\s+outfile',
            'into\s+dumpfile',
            'benchmark\s*\(\s*\d',
            'sleep\s*\(\s*\d',
            'waitfor\s+delay',
            'updatexml\s*\(',
            'extractvalue\s*\(',
            '\bor\s+1\s*=\s*1\b',
            "['\"]\s+or\s+['\"]\w+['\"]\s*=\s*['\"]\w+['\"]?",
            '@@\w+',
            'xp_cmdshell',
            'exec\s+master',
            'declare\s+@',
            // XSS
            '<\s*script',
            '<\s*iframe',
            '<\s*object',
            '<\s*embed',
            'javascript:',
            'vbscript:',
            'data:\s*text/\w+',
            'onerror\s*=',
            'onload\s*=',
            'onclick\s*=',
            'onmouseover\s*=',
            'onfocus\s*=',
            'onblur\s*=',
            'onchange\s*=',
            'onkeyup\s*=',
            'onkeydown\s*=',
            'onsubmit\s*=',
            'svg\s+onload\s*=',
            'document\.cookie',
            'document\.location',
            'fromCharCode',
            '\.innerHTML',
            'alert\s*\(',
            'prompt\s*\(',
            'confirm\s*\(',
            'eval\s*\(',
            // Command injection / remote code execution
            '\bsystem\s*\(',
            '\bshell_exec\s*\(',
            '\bpassthru\s*\(',
            '\bexec\s*\(',
            '\bbase64_decode\s*\(',
            ';\s*(?:cat|ls|id|whoami|wget|curl)\b',
            '<\?php',
            // Path traversal / Local File Inclusion
            '\.\./\.\./\.\.',
            '%2e%2e',
            '\betc/passwd',
            'boot\.ini',
            'php://filter',
        ];

        $requestData = json_encode($request->all());
        $fullUrl = $request->fullUrl();

        $requestDataDecoded = str_contains($requestData, '\\/') ? str_replace('\/', '/', $requestData) : $requestData;
        $fullUrlDecoded = str_contains($fullUrl, '%') ? rawurldecode($fullUrl) : $fullUrl;

        $haystacks = array_values(array_unique([
            $requestData,
            $requestDataDecoded,
            $fullUrl,
            $fullUrlDecoded,
        ]));

        foreach ($suspiciousPatterns as $pattern) {
            $regex = '/' . str_replace('/', '\/', $pattern) . '/i';
            foreach ($haystacks as $haystack) {
                if (@preg_match($regex, $haystack)) {
                    Log::channel('security')->error('Aktivitas mencurigakan terdeteksi', [
                        'pattern' => $pattern,
                        'user_id' => auth()->id(),
                        'email' => auth()->user()?->email,
                        'url' => $fullUrl,
                        'method' => $request->method(),
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'request_data' => substr($requestData, 0, 500),
                        'timestamp' => now()->toDateTimeString(),
                    ]);
                    $this->notifySecurityAlert($pattern, $request, $fullUrl);
                    abort(403, 'Forbidden');
                }
            }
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

    /**
     * Send an email alert to the security owner when a suspicious request is blocked.
     */
    private function notifySecurityAlert(string $pattern, Request $request, string $fullUrl): void
    {
        try {
            $subject = '[Keamanan ERP] Aktivitas Mencurigakan Terdeteksi';

            $body = '<h3>Peringatan Keamanan Sistem</h3>'
                . '<p>Sistem mendeteksi aktivitas mencurigakan dan memblokir request berikut:</p>'
                . '<ul>'
                . '<li><strong>Pattern:</strong> ' . e($pattern) . '</li>'
                . '<li><strong>URL:</strong> ' . e($fullUrl) . '</li>'
                . '<li><strong>Method:</strong> ' . e($request->method()) . '</li>'
                . '<li><strong>IP Address:</strong> ' . e($request->ip()) . '</li>'
                . '<li><strong>User Agent:</strong> ' . e($request->userAgent() ?? '-') . '</li>'
                . '<li><strong>Waktu:</strong> ' . now()->format('d/m/Y H:i:s') . '</li>'
                . '</ul>'
                . '<p>Request telah ditolak dengan status <strong>403 Forbidden</strong>.</p>';

            // Non-blocking: kirim via queue (QUEUE_CONNECTION=database) supaya request tidak menggantung
            Mail::to(config('mail.from.address'))
                ->queue(new GeneralEmail([
                    'subject' => $subject,
                    'body' => $body,
                    'from' => config('mail.from.address'),
                    'fromName' => config('mail.from.name'),
                ]));
        } catch (\Throwable $e) {
            Log::channel('security')->warning('Gagal mengirim email peringatan keamanan', [
                'error' => $e->getMessage(),
                'pattern' => $pattern,
                'timestamp' => now()->toDateTimeString(),
            ]);
        }
    }
}
