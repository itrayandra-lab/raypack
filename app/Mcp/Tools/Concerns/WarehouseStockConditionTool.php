<?php

namespace App\Mcp\Tools\Concerns;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Global\MasterDataQuery;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/**
 * Base class for the per-item stock condition pages.
 *
 * The portal aggregates every batch of an item with SUM(qty_available),
 * SUM(qty_reserved), and COUNT(DISTINCT batch_number). This needs a grouped
 * query plus manual pagination, so it cannot reuse MasterDataListTool.
 */
abstract class WarehouseStockConditionTool extends Tool
{
    public function __construct(
        protected readonly GlobalAccess $access,
        protected readonly MasterDataQuery $lookup,
        protected readonly GlobalPagination $pagination,
    ) {
        //
    }

    abstract protected function module(): string;

    abstract protected function permitted(User $user): bool;

    abstract protected function aggregateQuery(): QueryBuilder;

    abstract protected function applyItemNameFilter(QueryBuilder $query, string $prefix): void;

    abstract protected function displayNameColumn(): string;

    /**
     * @return array<string, mixed>
     */
    abstract protected function formatRow(object $row): array;

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->permitted($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->permitted($user)) {
            return Response::error('You do not have permission to view '.$this->module().'.');
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = $this->aggregateQuery();

        $itemId = $request->get('item_id');

        if (is_numeric($itemId)) {
            $query->where('t_stock.item_id', (int) $itemId);
        }

        $prefix = $this->lookup->prefix($request->get('q'));

        if ($prefix !== null) {
            $this->applyItemNameFilter($query, $prefix);
        }

        $condition = $this->lookup->text($request->get('condition'));
        $threshold = is_numeric($request->get('threshold'))
            ? (float) $request->get('threshold')
            : 10.0;

        $this->applyCondition($query, $condition, $threshold);

        $filters = [
            'q' => $this->lookup->text($request->get('q')),
            'item_id' => is_numeric($itemId) ? (int) $itemId : null,
            'condition' => $condition,
            'threshold' => $threshold,
        ];

        $total = (int) DB::query()->fromSub(clone $query, 'stock_condition')->count();
        $countOnly = filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN);

        if ($countOnly) {
            return Response::structured([
                'data' => [[
                    'key' => 'total',
                    'label' => 'Total items',
                    'count' => $total,
                ]],
                'meta' => [
                    'count_only' => true,
                    'total' => $total,
                    'filters' => $filters,
                ],
            ]);
        }

        $offset = ($window['page'] - 1) * $window['per_page'];

        $rows = $query
            ->orderByDesc('total_available')
            ->orderBy($this->displayNameColumn())
            ->offset($offset)
            ->limit($window['per_page'])
            ->get();

        return Response::structured([
            'data' => $rows->map(fn (object $row) => $this->formatRow($row))->values()->all(),
            'meta' => [
                ...$this->pagination->meta($window, $filters),
                'total' => $total,
                'last_page' => (int) ceil($total / $window['per_page']),
            ],
        ]);
    }

    protected function applyCondition(QueryBuilder $query, ?string $condition, float $threshold): void
    {
        match ($condition) {
            'habis' => $query
                ->havingRaw('COALESCE(SUM(t_stock.qty_available), 0) <= 0')
                ->havingRaw('COALESCE(SUM(t_stock.qty_reserved), 0) <= 0'),
            'ready' => $query->havingRaw('COALESCE(SUM(t_stock.qty_available), 0) > 0'),
            'reserved' => $query->havingRaw('COALESCE(SUM(t_stock.qty_reserved), 0) > 0'),
            'menipis' => $query
                ->havingRaw('COALESCE(SUM(t_stock.qty_available), 0) > 0')
                ->havingRaw('COALESCE(SUM(t_stock.qty_available), 0) < ?', [$threshold]),
            default => null,
        };
    }

    protected function stockStatus(object $row): string
    {
        $available = (float) $row->total_available;
        $reserved = (float) $row->total_reserved;

        if ($available <= 0 && $reserved <= 0) {
            return 'Habis';
        }

        if ($available > 0 && $reserved > 0) {
            return 'Ada Booking';
        }

        if ($available > 0) {
            return 'Ready';
        }

        return '-';
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'q' => $schema->string()
                ->description('Prefix search on the item name (ingredient/package name, brand, product, or supplier).'),
            'item_id' => $schema->integer()
                ->description('Exact item ID to inspect its batches (ingredient technical ID or packaging type ID).'),
            'condition' => $schema->string()
                ->enum(['habis', 'ready', 'reserved', 'menipis'])
                ->description('Aggregated condition: habis (no available and no reserved), ready, reserved (has reserved quantity), or menipis (0 < total_available < threshold).'),
            'threshold' => $schema->number()
                ->default(10)
                ->description('Upper bound for condition=menipis (default 10).'),
            'page' => $schema->integer()
                ->default(1)
                ->description('Page number, starting at 1. Pages beyond the configured row window are rejected.'),
            'per_page' => $schema->integer()
                ->default(10)
                ->description('Rows per page. Capped at the configured maximum (25 by default).'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the number of matching items instead of rows.'),
        ];
    }
}
