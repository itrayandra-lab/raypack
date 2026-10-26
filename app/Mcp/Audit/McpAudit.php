<?php

namespace App\Mcp\Audit;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final class McpAudit
{
    public static function enabled(): bool
    {
        return (bool) config('mcp.audit.enabled', true);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function log(string $event, array $context = [], string $level = 'info'): void
    {
        if (! self::enabled()) {
            return;
        }

        $context = [
            'event' => $event,
            'logged_at' => now()->toIso8601String(),
        ] + $context;

        try {
            if ($level === 'warning') {
                Log::warning('MCP_AUDIT', $context);

                return;
            }

            if ($level === 'error') {
                Log::error('MCP_AUDIT', $context);

                return;
            }

            Log::info('MCP_AUDIT', $context);
        } catch (Throwable) {
        }
    }

    public static function json(mixed $value, ?int $limit = null): string
    {
        $limit ??= (int) config('mcp.audit.max_payload_chars', 2000);

        $json = json_encode(
            $value,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($json === false) {
            return '[unencodable]';
        }

        return strlen($json) > $limit
            ? Str::limit($json, $limit, '...[truncated]')
            : $json;
    }

    public static function text(?string $value, ?int $limit = null): ?string
    {
        if ($value === null) {
            return null;
        }

        $limit ??= (int) config('mcp.audit.max_payload_chars', 2000);

        return Str::limit($value, $limit, '...[truncated]');
    }
}
