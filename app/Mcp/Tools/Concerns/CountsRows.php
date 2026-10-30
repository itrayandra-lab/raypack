<?php

namespace App\Mcp\Tools\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

/**
 * Adds a `count_only` shortcut to list tools that are not master-data tools.
 *
 * The count is a single SQL COUNT over the same filters as the list, so the
 * caller never has to page through rows to answer "how many".
 */
trait CountsRows
{
    protected function countOnlyRequested(Request $request): bool
    {
        return filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN);
    }

    protected function countOnlyResponse(Builder $query): ResponseFactory
    {
        $total = (int) (clone $query)->reorder()->count();

        return Response::structured([
            'data' => [[
                'key' => 'total',
                'label' => 'Total',
                'count' => $total,
            ]],
            'meta' => [
                'count_only' => true,
                'total' => $total,
                'group_by' => null,
                'returned' => 1,
                'truncated' => false,
            ],
        ]);
    }
}
