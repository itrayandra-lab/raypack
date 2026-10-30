<?php

namespace App\Mcp\Tools\Concerns;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Global\MasterDataAggregate;
use App\Mcp\Global\MasterDataQuery;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/**
 * Base class for read-only master data list tools.
 *
 * Only the columns needed by the response are selected, related models are
 * eager loaded per resource (not per row), and pagination reuses the global
 * MCP window so these tools stay light.
 */
abstract class MasterDataListTool extends Tool
{
    public function __construct(
        protected readonly GlobalAccess $access,
        protected readonly MasterDataQuery $lookup,
        protected readonly GlobalPagination $pagination,
        protected readonly MasterDataAggregate $aggregate,
    ) {
        //
    }

    abstract protected function module(): string;

    abstract protected function permitted(User $user): bool;

    abstract protected function baseQuery(): Builder;

    abstract protected function nameColumn(): string;

    /**
     * @return array<string, mixed>
     */
    abstract protected function formatRow(Model $row): array;

    protected function codeColumn(): ?string
    {
        return null;
    }

    protected function orderByColumn(): string
    {
        return 'id';
    }

    protected function orderDirection(): string
    {
        return 'asc';
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        //
    }

    /**
     * Optional module-specific row scope (for example company access for CRM).
     */
    protected function scopeForUser(Builder $query, User $user): void
    {
        //
    }

    /**
     * @return array<string, Type>
     */
    protected function filterSchema(JsonSchema $schema): array
    {
        return [];
    }

    /**
     * Whitelisted group columns for count_by. Each entry is passed to
     * MasterDataAggregate::group(); request input never reaches the SQL.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function aggregateGroups(): array
    {
        return [];
    }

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

        $query = $this->baseQuery();
        $this->lookup->applyLookup($query, $request, $this->nameColumn(), $this->codeColumn());
        $this->applyFilters($query, $request);
        $this->scopeForUser($query, $user);

        $countBy = $this->lookup->text($request->get('count_by'));
        $countOnly = filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN);
        $groups = $this->aggregateGroups();

        if ($countBy !== null && ! array_key_exists($countBy, $groups)) {
            return Response::error(sprintf(
                'Unsupported count_by value "%s". Available values: %s.',
                $countBy,
                $groups === [] ? '(none)' : implode(', ', array_keys($groups))
            ));
        }

        if ($countBy !== null || $countOnly) {
            return $this->countResponse($query, $request, $countBy, $groups);
        }

        $paginator = $query
            ->orderBy($this->orderByColumn(), $this->orderDirection())
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->map(fn (Model $row) => $this->formatRow($row))
                ->values()
                ->all(),
            'meta' => [
                ...$this->pagination->meta($window, [
                    'name' => $this->lookup->text($request->get('name')),
                    'q' => $this->lookup->text($request->get('q')),
                ]),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $groups
     */
    private function countResponse(Builder $query, Request $request, ?string $countBy, array $groups): Response|ResponseFactory
    {
        $total = $this->aggregate->total($query);
        $limit = (int) ($request->get('count_limit') ?: 25);
        $grouped = $countBy !== null
            ? $this->aggregate->group($query, $countBy, $groups[$countBy], $limit)
            : null;

        $data = $grouped['data'] ?? [[
            'key' => 'total',
            'label' => 'Total',
            'count' => $total,
        ]];

        return Response::structured([
            'data' => $data,
            'meta' => [
                'count_only' => true,
                'total' => $total,
                'group_by' => $countBy,
                'returned' => count($data),
                'truncated' => $grouped['truncated'] ?? false,
                'count_limit' => $limit,
                'limits' => [
                    'max_groups' => MasterDataAggregate::MAX_GROUPS,
                ],
                'filters' => [
                    'name' => $this->lookup->text($request->get('name')),
                    'q' => $this->lookup->text($request->get('q')),
                ],
            ],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        $groups = $this->aggregateGroups();

        return [
            'id' => $schema->integer()
                ->description('Exact record ID (primary key lookup).'),
            'name' => $schema->string()
                ->description('Exact name match. Uses the name index; do not add wildcards.'),
            'q' => $schema->string()
                ->description('Prefix search on name/code (indexed, no leading wildcard). Use when the exact name is unknown.'),
            'page' => $schema->integer()
                ->default(1)
                ->description('Page number, starting at 1. Pages beyond the configured row window are rejected.'),
            'per_page' => $schema->integer()
                ->default(10)
                ->description('Rows per page. Capped at the configured maximum (25 by default).'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the SQL COUNT for the current filters. No rows are scanned or returned.'),
            ...($groups === [] ? [] : [
                'count_by' => $schema->string()
                    ->enum(array_keys($groups))
                    ->description('Return SQL GROUP BY counts instead of rows. Use this to answer "how many per ..." without paging through data.'),
                'count_limit' => $schema->integer()
                    ->default(25)
                    ->description('Maximum number of grouped count rows (capped at '.MasterDataAggregate::MAX_GROUPS.').'),
            ]),
            ...$this->filterSchema($schema),
        ];
    }
}
