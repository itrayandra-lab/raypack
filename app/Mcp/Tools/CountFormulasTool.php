<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\FormulaListQuery;
use App\Mcp\Global\MasterDataAggregate;
use App\Mcp\Global\MasterDataQuery;
use App\Models\Formula;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('count_formulas')]
#[Description('Counts ERP RND formulas with SQL COUNT/GROUP BY. Use this for "how many" questions instead of paging list_formulas. Supports the same status visibility as the Formula Datatable, year/date ranges, formula id filters, and person-name prefix filters. Group by formulator, operator, creator, role, status, year, month, customer, brand, or product. Formula data is not filtered by company.')]
#[IsReadOnly]
class CountFormulasTool extends Tool
{
    private const GROUPS = [
        'formulator' => [
            'column' => 't_formula.formulator_id',
            'label_table' => 'm_employee',
            'label_column' => 'name',
        ],
        'operator' => [
            'column' => 't_formula.operator_id',
            'label_table' => 'm_employee',
            'label_column' => 'name',
        ],
        'creator' => [
            'column' => 't_formula.created_by',
            'label_table' => 'users',
            'label_column' => 'name',
        ],
        'status' => [
            'column' => 't_formula.status',
        ],
        'year' => [
            'expression' => 'YEAR(t_formula.created_at)',
            'order' => 'asc',
        ],
        'month' => [
            'expression' => "DATE_FORMAT(t_formula.created_at, '%Y-%m')",
            'order' => 'asc',
        ],
        'customer' => [
            'column' => 't_formula.customer_id',
            'label_table' => 'm_customer',
            'label_column' => 'nama_customer',
        ],
        'brand' => [
            'expression' => 'b.brand_name',
            'joins' => [
                ['t_sample_request as sr', 'sr.id', '=', 't_formula.sample_request_id'],
                ['m_brand as b', 'b.id', '=', 'sr.brand_id'],
            ],
        ],
        'product' => [
            'column' => 't_formula.product_name',
        ],
    ];

    private const PERSON_FIELDS = ['formulator', 'operator', 'creator', 'any'];

    public function __construct(
        private readonly FormulaListQuery $formulaListQuery,
        private readonly MasterDataQuery $lookup,
        private readonly MasterDataAggregate $aggregate,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null
            && $this->formulaListQuery->accessMode($user) !== null
            && $this->formulaListQuery->allowedStatuses($user) !== [];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user) {
            return Response::error('Unauthenticated.');
        }

        if ($this->formulaListQuery->accessMode($user) === null) {
            return Response::error('You do not have permission to view formulas.');
        }

        $allowedStatuses = $this->formulaListQuery->allowedStatuses($user);

        if ($allowedStatuses === []) {
            return Response::error('You do not have permission to view formulas with any status.');
        }

        $groupBy = (string) ($request->get('group_by') ?: 'total');
        $personField = (string) ($request->get('person_field') ?: 'formulator');

        if ($groupBy !== 'total' && $groupBy !== 'role' && ! array_key_exists($groupBy, self::GROUPS)) {
            return Response::error('Unsupported group_by value. Use total, role, '.implode(', ', array_keys(self::GROUPS)).'.');
        }

        if (! in_array($personField, self::PERSON_FIELDS, true)) {
            return Response::error('Unsupported person_field value. Use '.implode(', ', self::PERSON_FIELDS).'.');
        }

        $status = (string) ($request->get('status') ?: 'all');

        if ($status !== 'all' && ! in_array($status, $allowedStatuses, true)) {
            return Response::error('You do not have permission to view formulas with status "'.$status.'".');
        }

        $query = $this->baseQuery($request, $allowedStatuses, $status);
        $personPrefix = $this->lookup->prefix($request->get('person'));

        $limit = (int) ($request->get('count_limit') ?: 25);
        $filters = $this->filters($request, $groupBy, $personField);

        if ($groupBy === 'role') {
            return $this->roleBreakdown($query, $request, $personPrefix, $limit, $filters, $allowedStatuses);
        }

        if ($personPrefix !== null) {
            $this->applyPersonFilter($query, $personPrefix, $personField);
        }

        $total = $this->aggregate->total($query);

        if ($groupBy === 'total') {
            $data = [['key' => 'total', 'label' => 'Total', 'count' => $total]];
            $truncated = false;
        } else {
            $grouped = $this->aggregate->group($query, $groupBy, self::GROUPS[$groupBy], $limit);
            $data = $grouped['data'];
            $truncated = $grouped['truncated'];
        }

        return Response::structured([
            'data' => $data,
            'meta' => [
                'total' => $total,
                'group_by' => $groupBy,
                'returned' => count($data),
                'truncated' => $truncated,
                'count_limit' => $limit,
                'limits' => ['max_groups' => MasterDataAggregate::MAX_GROUPS],
                'access_mode' => $this->formulaListQuery->accessMode($user),
                'allowed_statuses' => $allowedStatuses,
                'filters' => $filters,
            ],
        ]);
    }

    private function baseQuery(Request $request, array $allowedStatuses, string $status): Builder
    {
        $query = Formula::query()->whereIn('t_formula.status', $allowedStatuses);

        if ($status !== 'all') {
            $query->where('t_formula.status', $status);
        }

        $year = $request->get('year');

        if (is_numeric($year)) {
            $year = (int) $year;
            $query->where('t_formula.created_at', '>=', $year.'-01-01 00:00:00')
                ->where('t_formula.created_at', '<', ($year + 1).'-01-01 00:00:00');
        }

        $dateFrom = $this->lookup->text($request->get('date_from'));

        if ($dateFrom !== null) {
            $query->where('t_formula.created_at', '>=', $dateFrom.' 00:00:00');
        }

        $dateTo = $this->lookup->text($request->get('date_to'));

        if ($dateTo !== null) {
            $query->where('t_formula.created_at', '<=', $dateTo.' 23:59:59');
        }

        $this->lookup->equal($query, $request, 'formulator_id', 't_formula.formulator_id');
        $this->lookup->equal($query, $request, 'operator_id', 't_formula.operator_id');
        $this->lookup->equal($query, $request, 'creator_id', 't_formula.created_by');
        $this->lookup->equal($query, $request, 'customer_id', 't_formula.customer_id');
        $this->lookup->equal($query, $request, 'sample_request_id', 't_formula.sample_request_id');

        $brandId = $request->get('brand_id');

        if (is_numeric($brandId)) {
            $query->whereHas('sampleRequest', fn (Builder $sampleRequest) => $sampleRequest->where('brand_id', (int) $brandId));
        }

        return $query;
    }

    private function applyPersonFilter(Builder $query, string $prefix, string $personField): void
    {
        if ($personField === 'any') {
            $query->where(function (Builder $query) use ($prefix): void {
                $query->whereHas('formulator', fn (Builder $employee) => $employee->where('name', 'like', $prefix))
                    ->orWhereHas('operator', fn (Builder $employee) => $employee->where('name', 'like', $prefix))
                    ->orWhereHas('creator', fn (Builder $creator) => $creator->where('name', 'like', $prefix));
            });

            return;
        }

        $query->whereHas($personField, fn (Builder $person) => $person->where('name', 'like', $prefix));
    }

    private function roleBreakdown(
        Builder $query,
        Request $request,
        ?string $personPrefix,
        int $limit,
        array $filters,
        array $allowedStatuses
    ): Response|ResponseFactory {
        if ($personPrefix === null) {
            return Response::error('person is required when group_by is role, for example "salwa".');
        }

        $data = [];

        foreach (['formulator', 'operator', 'creator'] as $role) {
            $roleQuery = clone $query;
            $this->applyPersonFilter($roleQuery, $personPrefix, $role);

            $data[] = [
                'key' => $role,
                'label' => ucfirst($role),
                'count' => $this->aggregate->total($roleQuery),
            ];
        }

        $anyQuery = clone $query;
        $this->applyPersonFilter($anyQuery, $personPrefix, 'any');

        return Response::structured([
            'data' => $data,
            'meta' => [
                'total' => $this->aggregate->total($anyQuery),
                'total_label' => 'distinct formulas where the person appears in any role',
                'group_by' => 'role',
                'returned' => count($data),
                'truncated' => false,
                'counts_may_overlap' => true,
                'count_limit' => $limit,
                'limits' => ['max_groups' => MasterDataAggregate::MAX_GROUPS],
                'access_mode' => $this->formulaListQuery->accessMode($request->user()),
                'allowed_statuses' => $allowedStatuses,
                'filters' => $filters,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request, string $groupBy, string $personField): array
    {
        return [
            'status' => $request->get('status') ?: 'all',
            'year' => $request->get('year'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
            'person' => $request->get('person'),
            'person_field' => $groupBy === 'role' ? 'role' : $personField,
            'formulator_id' => $request->get('formulator_id'),
            'operator_id' => $request->get('operator_id'),
            'creator_id' => $request->get('creator_id'),
            'customer_id' => $request->get('customer_id'),
            'brand_id' => $request->get('brand_id'),
            'sample_request_id' => $request->get('sample_request_id'),
            'group_by' => $groupBy,
        ];
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'group_by' => $schema->string()
                ->enum(['total', 'role', ...array_keys(self::GROUPS)])
                ->default('total')
                ->description('Aggregation to return. "total" returns one COUNT; "role" returns formulator/operator/creator counts for the person prefix; other values return GROUP BY counts.'),
            'status' => $schema->string()
                ->enum(['all', 'draft', 'checking', 'release', 'update'])
                ->default('all')
                ->description('Filter by formula status. "all" means every status the user may view.'),
            'year' => $schema->integer()
                ->description('Filter by created year, for example 2026. Uses a date range so it stays index-friendly.'),
            'date_from' => $schema->string()
                ->description('Created on or after this date (Y-m-d).'),
            'date_to' => $schema->string()
                ->description('Created on or before this date (Y-m-d).'),
            'person' => $schema->string()
                ->description('Person name prefix (indexed, no leading wildcard), for example "salwa".'),
            'person_field' => $schema->string()
                ->enum(self::PERSON_FIELDS)
                ->default('formulator')
                ->description('Which role the person filter applies to: formulator (default), operator, creator (created_by), or any.'),
            'formulator_id' => $schema->integer()
                ->description('Exact formulator employee ID (m_employee.id, from list_employees).'),
            'operator_id' => $schema->integer()
                ->description('Exact operator employee ID (m_employee.id, from list_employees).'),
            'creator_id' => $schema->integer()
                ->description('Exact creator user ID (users.id, from list_users).'),
            'customer_id' => $schema->integer()
                ->description('Exact customer ID (from list_customers).'),
            'brand_id' => $schema->integer()
                ->description('Exact brand ID from the linked sample request (from list_brands).'),
            'sample_request_id' => $schema->integer()
                ->description('Exact sample request ID (from list_sample_requests).'),
            'count_limit' => $schema->integer()
                ->default(25)
                ->description('Maximum number of grouped count rows (capped at '.MasterDataAggregate::MAX_GROUPS.').'),
        ];
    }
}
