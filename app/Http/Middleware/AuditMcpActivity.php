<?php

namespace App\Http\Middleware;

use App\Mcp\Audit\McpAudit;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class AuditMcpActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! McpAudit::enabled()) {
            return $next($request);
        }

        $startedAt = now();
        $started = hrtime(true);
        $cpuStarted = $this->cpuMicroseconds();
        $memoryStarted = memory_get_usage(true);

        if (function_exists('memory_reset_peak_usage')) {
            memory_reset_peak_usage();
        }

        $connection = DB::connection();
        $wasLogging = $connection->logging();
        $queryBaseline = $wasLogging ? count($connection->getQueryLog()) : 0;

        if (! $wasLogging) {
            $connection->flushQueryLog();
            $connection->enableQueryLog();
        }

        $response = null;
        $exception = null;

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            $exception = $e;
        }

        $queries = array_slice($connection->getQueryLog(), $queryBaseline);

        if (! $wasLogging) {
            $connection->disableQueryLog();
            $connection->flushQueryLog();
        }

        $this->record(
            $request,
            $response,
            $exception,
            $queries,
            $startedAt,
            $started,
            $cpuStarted,
            $memoryStarted,
        );

        if ($exception !== null) {
            throw $exception;
        }

        return $response;
    }

    /**
     * @param  array<int, array<string, mixed>>  $queries
     */
    private function record(
        Request $request,
        ?Response $response,
        ?Throwable $exception,
        array $queries,
        mixed $startedAt,
        int $started,
        ?int $cpuStarted,
        int $memoryStarted,
    ): void {
        $routeName = $request->route()?->getName();
        $routeUri = $request->route()?->uri();
        $kind = $routeName === 'mcp.oauth.register' ? 'oauth_register' : 'mcp';
        $event = $kind === 'oauth_register' ? 'mcp.oauth_register' : 'mcp.request';
        $status = $response?->getStatusCode() ?? $this->exceptionStatus($exception);
        $durationMs = round((hrtime(true) - $started) / 1_000_000, 2);
        $cpuEnded = $this->cpuMicroseconds();
        $cpuMs = $cpuStarted !== null && $cpuEnded !== null
            ? round(($cpuEnded - $cpuStarted) / 1000, 2)
            : null;
        $memoryPeak = memory_get_peak_usage(true);
        $memoryDelta = max(0, $memoryPeak - $memoryStarted);
        $requestBody = $this->jsonBody($request);
        $calls = $this->calls($requestBody);
        $responseSummary = $this->responseSummary($response);
        $queryStats = $this->queryStats($queries);
        $requestBytes = strlen($request->getContent());
        $responseBytes = $this->responseBytes($response);
        $user = $request->user();
        $flags = $this->flags(
            $calls,
            $responseSummary,
            $queryStats,
            $durationMs,
            $memoryDelta,
            $requestBytes,
            $responseBytes,
            $status,
        );

        $context = [
            'kind' => $kind,
            'route' => $routeName ?? $routeUri,
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $status,
            'success' => $exception === null && $status < 400,
            'ip' => $request->ip(),
            'user_agent' => McpAudit::text($request->userAgent(), 500),
            'request_id' => $this->requestId($request),
            'started_at' => $startedAt->toIso8601String(),
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'user_email' => $user?->email,
            'user_is_active' => $user?->is_active,
            'oauth_client_id' => $this->oauthClientId($user),
            'duration_ms' => $durationMs,
            'cpu_ms' => $cpuMs,
            'memory_start_mb' => round($memoryStarted / 1048576, 2),
            'memory_peak_mb' => round($memoryPeak / 1048576, 2),
            'memory_delta_mb' => round($memoryDelta / 1048576, 2),
            'db_queries' => $queryStats['count'],
            'db_time_ms' => $queryStats['time_ms'],
            'slowest_query' => $queryStats['slowest'],
            'request_bytes' => $requestBytes,
            'response_bytes' => $responseBytes,
            'jsonrpc_calls' => $calls,
            'tools' => array_values(array_unique(array_filter(array_column($calls, 'tool')))),
            'response' => $responseSummary,
            'flags' => $flags,
        ];

        if ($kind === 'oauth_register') {
            $context['registration'] = $this->registrationContext($requestBody, $response);
        }

        if ($exception !== null) {
            $context['exception'] = [
                'class' => $exception::class,
                'message' => McpAudit::text($exception->getMessage(), 1000),
            ];
        }

        McpAudit::log($event, $context, $flags === [] ? 'info' : 'warning');
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonBody(Request $request): array
    {
        $content = $request->getContent();

        if (! is_string($content) || $content === '') {
            return [];
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, array<string, mixed>>
     */
    private function calls(array $payload): array
    {
        $calls = [];

        foreach ($this->messages($payload) as $message) {
            if (! is_array($message) || ! is_string($message['method'] ?? null)) {
                continue;
            }

            $params = is_array($message['params'] ?? null) ? $message['params'] : [];
            $call = [
                'method' => $message['method'],
                'id' => $message['id'] ?? null,
            ];

            if ($message['method'] === 'initialize') {
                $client = $params['clientInfo'] ?? null;

                if (is_array($client)) {
                    $call['client'] = McpAudit::json($client, 500);
                }

                if (isset($params['protocolVersion']) && is_scalar($params['protocolVersion'])) {
                    $call['protocol_version'] = (string) $params['protocolVersion'];
                }
            }

            if ($message['method'] === 'tools/call') {
                $call['tool'] = is_string($params['name'] ?? null) ? $params['name'] : null;
                $arguments = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

                $call['arguments'] = McpAudit::json($arguments);
                $call['parameters'] = $this->toolParameters($arguments);
            } elseif (isset($message['params'])) {
                $call['params'] = McpAudit::json($message['params'], 1000);
            }

            $calls[] = $call;
        }

        return $calls;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function toolParameters(array $arguments): array
    {
        $parameters = [
            'search' => isset($arguments['search']) && is_scalar($arguments['search'])
                ? McpAudit::text((string) $arguments['search'], 200)
                : null,
            'status' => isset($arguments['status']) && is_scalar($arguments['status'])
                ? (string) $arguments['status']
                : null,
            'page' => isset($arguments['page']) && is_numeric($arguments['page'])
                ? (int) $arguments['page']
                : null,
            'per_page' => isset($arguments['per_page']) && is_numeric($arguments['per_page'])
                ? (int) $arguments['per_page']
                : null,
            'formula_id' => isset($arguments['formula_id']) && is_numeric($arguments['formula_id'])
                ? (int) $arguments['formula_id']
                : null,
        ];

        return array_filter($parameters, fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, array<string, mixed>>
     */
    private function messages(array $payload): array
    {
        if ($payload === []) {
            return [];
        }

        return array_is_list($payload) ? $payload : [$payload];
    }

    /**
     * @return array<string, mixed>
     */
    private function responseSummary(?Response $response): array
    {
        if ($response === null) {
            return [];
        }

        if ($response instanceof StreamedResponse) {
            return ['streamed' => true];
        }

        $content = $response->getContent();

        if (! is_string($content) || $content === '') {
            return [];
        }

        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            return ['raw' => McpAudit::text($content, 1000)];
        }

        $messages = [];

        foreach ($this->messages($decoded) as $message) {
            if (! is_array($message)) {
                continue;
            }

            $item = ['id' => $message['id'] ?? null];

            if (isset($message['error']) && is_array($message['error'])) {
                $item['error'] = [
                    'code' => $message['error']['code'] ?? null,
                    'message' => is_string($message['error']['message'] ?? null)
                        ? McpAudit::text($message['error']['message'], 500)
                        : null,
                ];
            }

            $result = $message['result'] ?? null;

            if (is_array($result)) {
                $item['result_keys'] = array_keys($result);

                if (isset($result['tools']) && is_array($result['tools'])) {
                    $item['tools'] = array_values(array_filter(array_map(
                        fn (mixed $tool): ?string => is_array($tool) && is_string($tool['name'] ?? null)
                            ? $tool['name']
                            : null,
                        $result['tools']
                    )));
                }

                $structured = is_array($result['structuredContent'] ?? null)
                    ? $result['structuredContent']
                    : null;

                if ($structured !== null) {
                    $item['structured_keys'] = array_keys($structured);

                    if (is_array($structured['meta'] ?? null)) {
                        $item['meta'] = array_intersect_key(
                            $structured['meta'],
                            array_flip(['total', 'page', 'per_page', 'last_page', 'allowed_statuses', 'counts', 'filters'])
                        );
                    }

                    if (isset($structured['data']) && is_array($structured['data'])) {
                        $rows = array_values(array_filter($structured['data'], 'is_array'));

                        $item['row_count'] = count($rows);
                        $item['formula_ids'] = array_slice(array_values(array_filter(array_map(
                            fn (array $row): ?int => is_numeric($row['id'] ?? null) ? (int) $row['id'] : null,
                            $rows
                        ))), 0, 5);
                        $item['formula_numbers'] = array_slice(array_values(array_filter(array_map(
                            fn (array $row): ?string => is_string($row['formula_no'] ?? null) ? $row['formula_no'] : null,
                            $rows
                        ))), 0, 5);
                    }

                    foreach (['id', 'formula_no', 'status', 'email', 'name'] as $key) {
                        if (array_key_exists($key, $structured)) {
                            $item[$key === 'id' ? 'structured_id' : $key] = $structured[$key];
                        }
                    }

                    foreach (['details', 'procedures'] as $key) {
                        if (isset($structured[$key]) && is_array($structured[$key])) {
                            $item[$key.'_count'] = count($structured[$key]);
                        }
                    }

                    $item['is_error'] = (bool) ($result['isError'] ?? $structured['isError'] ?? false);
                }

                if (isset($result['content']) && is_array($result['content'])) {
                    $item['content_count'] = count($result['content']);
                    $texts = [];

                    foreach ($result['content'] as $contentItem) {
                        if (is_array($contentItem) && is_string($contentItem['text'] ?? null)) {
                            $texts[] = $contentItem['text'];
                        }
                    }

                    if ($texts !== []) {
                        $item['content_text'] = McpAudit::text(implode("\n", $texts), 1000);
                    }
                }
            }

            $messages[] = $item;
        }

        return ['messages' => $messages];
    }

    /**
     * @param  array<int, array<string, mixed>>  $queries
     * @return array{count: int, time_ms: float, slowest: ?array<string, mixed>}
     */
    private function queryStats(array $queries): array
    {
        $time = 0.0;
        $slowest = null;

        foreach ($queries as $query) {
            $queryTime = (float) ($query['time'] ?? 0);
            $time += $queryTime;

            if ($slowest === null || $queryTime > $slowest['time_ms']) {
                $sql = preg_replace('/\s+/', ' ', (string) ($query['query'] ?? ''));

                $slowest = [
                    'time_ms' => round($queryTime, 2),
                    'sql' => McpAudit::text($sql, 500),
                ];
            }
        }

        return [
            'count' => count($queries),
            'time_ms' => round($time, 2),
            'slowest' => $slowest,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $calls
     * @param  array<string, mixed>  $responseSummary
     * @param  array{count: int, time_ms: float, slowest: ?array<string, mixed>}  $queryStats
     * @return array<int, string>
     */
    private function flags(
        array $calls,
        array $responseSummary,
        array $queryStats,
        float $durationMs,
        int $memoryDelta,
        int $requestBytes,
        int $responseBytes,
        int $status,
    ): array {
        $flags = [];

        if (in_array($status, [401, 403], true)) {
            $flags[] = 'auth_denied';
        }

        if ($status === 429) {
            $flags[] = 'rate_limited';
        }

        if ($status >= 500) {
            $flags[] = 'server_error';
        }

        if ($status >= 400 && ! in_array($status, [401, 403, 429], true)) {
            $flags[] = 'http_error';
        }

        if ($queryStats['count'] >= (int) config('mcp.audit.many_queries', 50)) {
            $flags[] = 'many_queries';
        }

        if ($queryStats['time_ms'] >= (float) config('mcp.audit.slow_db_ms', 1000)) {
            $flags[] = 'slow_db';
        }

        if ($durationMs >= (float) config('mcp.audit.slow_request_ms', 5000)) {
            $flags[] = 'slow_request';
        }

        if ($memoryDelta >= (int) config('mcp.audit.high_memory_mb', 64) * 1048576) {
            $flags[] = 'high_memory';
        }

        if ($requestBytes >= (int) config('mcp.audit.large_response_kb', 1024) * 1024) {
            $flags[] = 'large_request';
        }

        if ($responseBytes >= (int) config('mcp.audit.large_response_kb', 1024) * 1024) {
            $flags[] = 'large_response';
        }

        $maxPerPage = max(1, (int) config('mcp.limits.max_per_page', 25));
        $maxRows = max($maxPerPage, (int) config('mcp.limits.max_rows', 250));

        foreach ($calls as $call) {
            $tool = $call['tool'] ?? null;

            if (! is_string($tool) || (! str_starts_with($tool, 'list_') && ! in_array($tool, ['formulas', 'sample_deliveries', 'management_prices', 'purchase_orders', 'invoices', 'delivery_notes'], true))) {
                continue;
            }

            $parameters = is_array($call['parameters'] ?? null) ? $call['parameters'] : [];
            $section = strtolower((string) ($parameters['section'] ?? 'formula'));
            $formulaId = $parameters['formula_id'] ?? null;
            $groupBy = $parameters['group_by'] ?? null;
            $countOnly = filter_var($parameters['count_only'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $isFormulaListMode = $tool === 'formulas'
                && $section === 'formula'
                && ($formulaId === null || $formulaId === '')
                && ($groupBy === null || $groupBy === '')
                && ! $countOnly;
            $requestedPerPage = max(1, (int) ($parameters['per_page'] ?? 10));
            $requestedPage = max(1, (int) ($parameters['page'] ?? 1));

            if ($requestedPerPage > $maxPerPage) {
                $flags[] = 'max_page_size';
            }

            if (($requestedPage - 1) * min($requestedPerPage, $maxPerPage) >= $maxRows) {
                $flags[] = 'page_window_exceeded';
            }

            if ($isFormulaListMode && ($parameters['status'] ?? null) === 'all') {
                $flags[] = 'all_statuses';
            }
        }

        foreach ($responseSummary['messages'] ?? [] as $message) {
            if (isset($message['error']) || ! empty($message['is_error'])) {
                $flags[] = 'tool_error';
            }
        }

        return array_values(array_unique($flags));
    }

    /**
     * @param  array<string, mixed>  $requestBody
     * @return array<string, mixed>
     */
    private function registrationContext(array $requestBody, ?Response $response): array
    {
        $context = [];

        foreach (['client_name', 'redirect_uris', 'grant_types', 'token_endpoint_auth_method', 'scope'] as $key) {
            if (array_key_exists($key, $requestBody)) {
                $context[$key] = $requestBody[$key];
            }
        }

        if (is_string($context['client_name'] ?? null)) {
            $context['client_name'] = McpAudit::text($context['client_name'], 200);
        }

        if (is_array($context['redirect_uris'] ?? null)) {
            $context['redirect_uris'] = array_slice(array_map(
                fn (mixed $uri): mixed => is_string($uri) ? McpAudit::text($uri, 500) : $uri,
                $context['redirect_uris']
            ), 0, 10);
        }

        if ($response !== null) {
            $body = json_decode((string) $response->getContent(), true);

            if (is_array($body)) {
                foreach (['client_id', 'scope', 'token_endpoint_auth_method'] as $key) {
                    if (array_key_exists($key, $body)) {
                        $context['response_'.$key] = $body[$key];
                    }
                }
            }
        }

        return $context;
    }

    private function responseBytes(?Response $response): int
    {
        if ($response === null || $response instanceof StreamedResponse) {
            return 0;
        }

        $content = $response->getContent();

        return is_string($content) ? strlen($content) : 0;
    }

    private function oauthClientId(mixed $user): ?string
    {
        if (! is_object($user) || ! method_exists($user, 'token')) {
            return null;
        }

        $token = $user->token();

        if (! is_object($token) || ! isset($token->client_id)) {
            return null;
        }

        return (string) $token->client_id;
    }

    private function requestId(Request $request): string
    {
        $requestId = $request->header('X-Request-Id');

        return is_string($requestId) && $requestId !== ''
            ? (string) McpAudit::text($requestId, 100)
            : (string) Str::uuid();
    }

    private function exceptionStatus(?Throwable $exception): int
    {
        if ($exception === null) {
            return 500;
        }

        if ($exception instanceof AuthenticationException) {
            return 401;
        }

        if ($exception instanceof AuthorizationException) {
            return 403;
        }

        if ($exception instanceof ValidationException) {
            return 422;
        }

        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }

        return 500;
    }

    private function cpuMicroseconds(): ?int
    {
        if (! function_exists('getrusage')) {
            return null;
        }

        $usage = getrusage();

        if (! is_array($usage)) {
            return null;
        }

        $user = ((int) ($usage['ru_utime.tv_sec'] ?? 0) * 1_000_000)
            + (int) ($usage['ru_utime.tv_usec'] ?? 0);
        $system = ((int) ($usage['ru_stime.tv_sec'] ?? 0) * 1_000_000)
            + (int) ($usage['ru_stime.tv_usec'] ?? 0);

        return $user + $system;
    }
}
