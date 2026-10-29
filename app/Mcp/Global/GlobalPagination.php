<?php

namespace App\Mcp\Global;

use Laravel\Mcp\Request;

class GlobalPagination
{
    /**
     * @return array{page: int, per_page: int, max_per_page: int, max_rows: int, max_page: int, error: ?string}
     */
    public function resolve(Request $request): array
    {
        $page = max(1, (int) $request->get('page', 1));
        $maxPerPage = max(1, (int) config('mcp.limits.max_per_page', 25));
        $maxRows = max($maxPerPage, (int) config('mcp.limits.max_rows', 250));
        $requestedPerPage = max(1, min($maxPerPage, (int) $request->get('per_page', 10)));
        $offset = ($page - 1) * $requestedPerPage;

        if ($offset >= $maxRows) {
            return [
                'page' => $page,
                'per_page' => $requestedPerPage,
                'max_per_page' => $maxPerPage,
                'max_rows' => $maxRows,
                'max_page' => (int) ceil($maxRows / $requestedPerPage),
                'error' => "Page {$page} is outside the allowed window. This tool can return at most {$maxRows} rows per filtered query; narrow the filters.",
            ];
        }

        return [
            'page' => $page,
            'per_page' => min($requestedPerPage, $maxRows - $offset),
            'max_per_page' => $maxPerPage,
            'max_rows' => $maxRows,
            'max_page' => (int) ceil($maxRows / $requestedPerPage),
            'error' => null,
        ];
    }

    /**
     * @param  array{page: int, per_page: int, max_per_page: int, max_rows: int, max_page: int, error: ?string}  $window
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function meta(array $window, array $filters = []): array
    {
        return [
            'page' => $window['page'],
            'per_page' => $window['per_page'],
            'limits' => [
                'max_per_page' => $window['max_per_page'],
                'max_rows' => $window['max_rows'],
                'max_page' => $window['max_page'],
            ],
            'filters' => $filters,
        ];
    }
}
