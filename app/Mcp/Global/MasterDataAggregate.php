<?php

namespace App\Mcp\Global;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Database-side counting for read-only MCP tools.
 *
 * Counts and grouped counts are answered with SQL COUNT/GROUP BY so callers
 * never have to page through rows. Group columns are always taken from a
 * per-tool whitelist, never from raw request input.
 */
class MasterDataAggregate
{
    public const MAX_GROUPS = 50;

    public function total(Builder $query): int
    {
        return (int) (clone $query)->reorder()->count();
    }

    /**
     * @param  array<string, mixed>  $spec
     * @return array{key: string, data: array<int, array<string, mixed>>, truncated: bool}
     */
    public function group(Builder $query, string $key, array $spec, int $limit = 25): array
    {
        $limit = max(1, min($limit, self::MAX_GROUPS));

        $query = clone $query;
        $query->reorder();

        foreach ($spec['joins'] ?? [] as $join) {
            $query->leftJoin($join[0], $join[1], $join[2], $join[3]);
        }

        // Drop the list SELECT (and withCount subqueries) so only the
        // aggregate expression and COUNT(*) remain.
        $query->getQuery()->columns = null;

        $expression = $spec['expression'] ?? $spec['column'];

        $rows = $query
            ->selectRaw($expression.' as group_key')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupByRaw($expression)
            ->orderByRaw(($spec['order'] ?? 'desc') === 'asc' ? 'group_key asc' : 'aggregate desc')
            ->limit($limit + 1)
            ->get();

        $truncated = $rows->count() > $limit;
        $rows = $rows->take($limit);

        $labels = $this->labels($spec, $rows->pluck('group_key')->all());

        return [
            'key' => $key,
            'data' => $rows
                ->map(function ($row) use ($spec, $labels): array {
                    $groupKey = $row->group_key;

                    return [
                        'key' => $groupKey,
                        'label' => $labels[$groupKey] ?? $this->fallbackLabel($groupKey),
                        'count' => (int) $row->aggregate,
                    ];
                })
                ->values()
                ->all(),
            'truncated' => $truncated,
        ];
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  array<int, mixed>  $keys
     * @return array<string|int, string>
     */
    private function labels(array $spec, array $keys): array
    {
        if (! isset($spec['label_table'], $spec['label_column'])) {
            return [];
        }

        $keys = array_values(array_filter($keys, fn ($key) => $key !== null && $key !== ''));

        if ($keys === []) {
            return [];
        }

        $labelKey = $spec['label_key'] ?? 'id';

        return DB::table($spec['label_table'])
            ->whereIn($labelKey, $keys)
            ->pluck($spec['label_column'], $labelKey)
            ->all();
    }

    private function fallbackLabel(mixed $key): string
    {
        if ($key === null || $key === '') {
            return '(empty)';
        }

        return (string) $key;
    }
}
