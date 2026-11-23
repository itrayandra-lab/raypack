<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\FormulaListQuery;
use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Global\MasterDataAggregate;
use App\Mcp\Global\MasterDataQuery;
use App\Models\Formula;
use App\Models\FormulaDetail;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('formulas')]
#[Description('Single tool for ERP RND formulas and formula details. Formula section (default): paginated list, one formula by formula_id with composition, SQL COUNT, and grouped counts by formulator/operator/creator/role/status/year/month/customer/brand/product. Dedicated name filters: product_name, brand_name, customer_name, sales_name, sales_code, formulator_name, operator_name, creator_name, updater_name with name_match exact/prefix/contains, usable in both list and count modes. Sales (Marketing) is the company linked by sales_id. Detail section (section=detail or a detail-only filter): paginated formula detail rows and one row by formula_detail_id. Formula access requires view formulas plus a status permission, or monitoring formulas. Detail rows require view formula specifications; procedures are included only with view procedures. Formula data is not filtered by company.')]
#[IsReadOnly]
class FormulasTool extends Tool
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

    private const DETAIL_GROUPS = [
        'formula' => ['column' => 'formula_id', 'label_table' => 't_formula', 'label_column' => 'formula_no'],
        'phase' => ['column' => 'phase'],
        'supplier' => ['column' => 'supplier_id', 'label_table' => 'm_supplier', 'label_column' => 'supplier_name'],
    ];

    private const DETAIL_HINTS = [
        'formula_detail_id',
        'ingredient_master_id',
        'supplier_id',
        'function_id',
        'phase',
        'count_by',
        'id',
        'name',
        'q',
    ];

    private const NAME_MATCHES = ['exact', 'prefix', 'contains'];

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly FormulaListQuery $formulaListQuery,
        private readonly GlobalPagination $pagination,
        private readonly MasterDataQuery $lookup,
        private readonly MasterDataAggregate $aggregate,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        if ($user === null) {
            return false;
        }

        return $this->canUseFormulaSection($user) || $this->canUseDetailSection($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user) {
            return Response::error('Unauthenticated.');
        }

        $section = $this->resolveSection($request);

        if ($section === null) {
            return Response::error('Unsupported section value. Use formula or detail.');
        }

        return $section === 'detail'
            ? $this->handleDetailSection($request, $user)
            : $this->handleFormulaSection($request, $user);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'section' => $schema->string()
                ->enum(['formula', 'detail'])
                ->description('Section to query. "formula" (default) lists/counts formulas or returns one formula by formula_id. "detail" lists formula detail rows or returns one row by formula_detail_id. When omitted, a detail-only filter automatically selects the detail section.'),
            'formula_id' => $schema->integer()
                ->description('In the formula section, returns one formula by ID. In section=detail, filters detail rows by formula ID.'),
            'formula_detail_id' => $schema->integer()
                ->description('Returns one formula detail row by ID. Automatically selects the detail section.'),
            'search' => $schema->string()
                ->description('Formula section: searches formula_no, product_name, and customer name. "inovasi"/"innovation" also matches innovation formulas.'),
            'product_name' => $schema->string()
                ->description('Formula section: filter by product name only (t_formula.product_name). Uses name_match, default prefix.'),
            'brand_name' => $schema->string()
                ->description('Formula section: filter by brand name from the linked sample request. Uses name_match, default prefix.'),
            'customer_name' => $schema->string()
                ->description('Formula section: filter by customer name only (m_customer.nama_customer). Uses name_match, default prefix.'),
            'sales_name' => $schema->string()
                ->description('Formula section: filter by Sales/PIC (Marketing) company name only (m_company.nama, linked by sales_id). Uses name_match, default prefix.'),
            'sales_code' => $schema->string()
                ->description('Formula section: filter by Sales/PIC (Marketing) company code only (m_company.code, linked by sales_id). Uses name_match, default prefix.'),
            'formulator_name' => $schema->string()
                ->description('Formula section: filter by formulator employee name only (m_employee.name). Uses name_match, default prefix.'),
            'operator_name' => $schema->string()
                ->description('Formula section: filter by operator employee name only (m_employee.name). Uses name_match, default prefix.'),
            'creator_name' => $schema->string()
                ->description('Formula section: filter by creator user name only (users.name). Uses name_match, default prefix.'),
            'updater_name' => $schema->string()
                ->description('Formula section: filter by last updater user name only (users.name). Uses name_match, default prefix.'),
            'name_match' => $schema->string()
                ->enum(self::NAME_MATCHES)
                ->default('prefix')
                ->description('Match mode for product_name, brand_name, customer_name, sales_name, sales_code, formulator_name, operator_name, creator_name, and updater_name: exact, prefix, or contains.'),
            'status' => $schema->string()
                ->enum(['all', 'draft', 'checking', 'release', 'update'])
                ->default('all')
                ->description('Formula section status filter. "all" means every status the user may view.'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the SQL COUNT for the current section and filters.'),
            'page' => $schema->integer()
                ->default(1)
                ->description('Page number, starting at 1. Pages beyond the configured row window are rejected.'),
            'per_page' => $schema->integer()
                ->default(10)
                ->description('Rows per page. Capped at the configured maximum (25 by default).'),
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
                ->description('Exact sample request ID (from sample_requests).'),
            'group_by' => $schema->string()
                ->enum(['total', 'role', ...array_keys(self::GROUPS)])
                ->default('total')
                ->description('Formula section aggregation. "total" returns one COUNT; "role" returns formulator/operator/creator counts for person; other values return GROUP BY counts.'),
            'year' => $schema->integer()
                ->description('Formula section: filter by created year, for example 2026.'),
            'date_from' => $schema->string()
                ->description('Formula section: created on or after this date (Y-m-d).'),
            'date_to' => $schema->string()
                ->description('Formula section: created on or before this date (Y-m-d).'),
            'person' => $schema->string()
                ->description('Formula section: person name prefix, for example "salwa". Required for group_by=role.'),
            'person_field' => $schema->string()
                ->enum(self::PERSON_FIELDS)
                ->default('formulator')
                ->description('Formula section: which role the person filter applies to.'),
            'count_limit' => $schema->integer()
                ->default(25)
                ->description('Maximum number of grouped count rows (capped at '.MasterDataAggregate::MAX_GROUPS.').'),
            'ingredient_master_id' => $schema->integer()
                ->description('Detail section: filter by ingredient master ID (from list_ingredient_masters).'),
            'supplier_id' => $schema->integer()
                ->description('Detail section: filter by supplier ID (from list_suppliers).'),
            'function_id' => $schema->integer()
                ->description('Detail section: filter by ingredient function ID (from list_ingredient_functions).'),
            'phase' => $schema->string()
                ->description('Detail section: filter by exact formula phase.'),
            'count_by' => $schema->string()
                ->enum(array_keys(self::DETAIL_GROUPS))
                ->description('Detail section: return SQL GROUP BY counts instead of rows.'),
            'id' => $schema->integer()
                ->description('Detail section: exact formula detail row ID.'),
            'name' => $schema->string()
                ->description('Detail section: exact match on the detail row ID column.'),
            'q' => $schema->string()
                ->description('Detail section: prefix search on the detail row ID column.'),
        ];
    }

    private function canUseFormulaSection(User $user): bool
    {
        return $this->formulaListQuery->accessMode($user) !== null
            && $this->formulaListQuery->allowedStatuses($user) !== [];
    }

    private function canUseDetailSection(User $user): bool
    {
        return $this->access->formulaSpecifications($user);
    }

    private function resolveSection(Request $request): ?string
    {
        $section = strtolower((string) ($request->get('section') ?? ''));

        if ($section !== '') {
            return in_array($section, ['formula', 'detail'], true) ? $section : null;
        }

        foreach (self::DETAIL_HINTS as $key) {
            $value = $request->get($key);

            if ($value !== null && $value !== '') {
                return 'detail';
            }
        }

        return 'formula';
    }

    private function handleFormulaSection(Request $request, User $user): Response|ResponseFactory
    {
        if ($this->formulaListQuery->accessMode($user) === null) {
            return Response::error('You do not have permission to view formulas.');
        }

        if ($this->formulaListQuery->allowedStatuses($user) === []) {
            return Response::error('You do not have permission to view formulas with any status.');
        }

        $nameMatch = strtolower((string) ($request->get('name_match') ?: 'prefix'));

        if (! in_array($nameMatch, self::NAME_MATCHES, true)) {
            return Response::error('Unsupported name_match value. Use '.implode(', ', self::NAME_MATCHES).'.');
        }

        $formulaId = $request->get('formula_id');

        if ($formulaId !== null && $formulaId !== '') {
            if (! is_numeric($formulaId)) {
                return Response::error('A numeric formula_id is required.');
            }

            return $this->formulaDetailResponse($user, (int) $formulaId);
        }

        $groupByValue = $request->get('group_by');
        $countOnly = filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN);

        if (($groupByValue !== null && $groupByValue !== '') || $countOnly) {
            return $this->formulaAggregateResponse($request, $user, (string) ($groupByValue ?: 'total'), $nameMatch);
        }

        $status = (string) ($request->get('status') ?: 'all');
        $search = $this->lookup->text($request->get('search'));
        $formulatorId = $request->get('formulator_id');
        $formulatorId = is_numeric($formulatorId) ? (int) $formulatorId : null;
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = $this->formulaListQuery->baseQuery($user);
        $this->formulaListQuery->applyFilters($query, $status, $search, $formulatorId);
        $this->applyFormulaNameFilters($query, $request, $nameMatch);

        $paginator = $query->paginate($window['per_page'], ['*'], 'page', $window['page']);
        $counts = $window['page'] === 1 ? $this->formulaListQuery->counts($user) : null;
        $allowedStatuses = $counts['allowed_statuses'] ?? $this->formulaListQuery->allowedStatuses($user);
        $start = $paginator->firstItem() ?? 0;

        $data = collect($paginator->items())
            ->values()
            ->map(fn (Formula $formula, int $index) => $this->formatFormulaListRow($formula, $start + $index))
            ->all();

        return Response::structured([
            'data' => $data,
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'access_mode' => $this->formulaListQuery->accessMode($user),
                'allowed_statuses' => $allowedStatuses,
                'counts' => $counts['counts'] ?? null,
                'limits' => [
                    'max_per_page' => $window['max_per_page'],
                    'max_rows' => $window['max_rows'],
                    'max_page' => $window['max_page'],
                ],
                'filters' => [
                    'search' => $search,
                    'status' => $status,
                    'formulator_id' => $formulatorId,
                    'product_name' => $this->lookup->text($request->get('product_name')),
                    'brand_name' => $this->lookup->text($request->get('brand_name')),
                    'customer_name' => $this->lookup->text($request->get('customer_name')),
                    'sales_name' => $this->lookup->text($request->get('sales_name')),
                    'sales_code' => $this->lookup->text($request->get('sales_code')),
                    'formulator_name' => $this->lookup->text($request->get('formulator_name')),
                    'operator_name' => $this->lookup->text($request->get('operator_name')),
                    'creator_name' => $this->lookup->text($request->get('creator_name')),
                    'updater_name' => $this->lookup->text($request->get('updater_name')),
                    'name_match' => $nameMatch,
                ],
            ],
        ]);
    }

    private function formulaDetailResponse(User $user, int $formulaId): Response|ResponseFactory
    {
        $canViewProcedures = $this->access->procedures($user);
        $relations = [
            'sampleRequest.brand',
            'customer',
            'sales',
            'formulator',
            'operator',
            'creator',
            'updater',
            'details.ingredientMaster',
            'details.function',
        ];

        if ($canViewProcedures) {
            $relations[] = 'procedures';
        }

        $formula = Formula::with($relations)->find($formulaId);

        if (! $formula || ! in_array($formula->status, $this->formulaListQuery->allowedStatuses($user), true)) {
            return Response::error('Formula not found or not accessible.');
        }

        return Response::structured($this->formatFormulaDetail($formula, $canViewProcedures));
    }

    private function formulaAggregateResponse(Request $request, User $user, string $groupBy, string $nameMatch): Response|ResponseFactory
    {
        $allowedStatuses = $this->formulaListQuery->allowedStatuses($user);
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

        $query = $this->formulaCountQuery($request, $allowedStatuses, $status, $nameMatch);
        $personPrefix = $this->lookup->prefix($request->get('person'));
        $limit = (int) ($request->get('count_limit') ?: 25);
        $filters = $this->formulaCountFilters($request, $groupBy, $personField, $nameMatch);

        if ($groupBy === 'role') {
            return $this->roleBreakdown($query, $user, $personPrefix, $limit, $filters, $allowedStatuses);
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

    private function formulaCountQuery(Request $request, array $allowedStatuses, string $status, string $nameMatch): Builder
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

        $this->applyFormulaNameFilters($query, $request, $nameMatch);

        return $query;
    }

    private function applyFormulaNameFilters(Builder $query, Request $request, string $nameMatch): void
    {
        $productName = $this->lookup->text($request->get('product_name'));

        if ($productName !== null) {
            $this->applyNamePattern($query, 't_formula.product_name', $productName, $nameMatch);
        }

        $customerName = $this->lookup->text($request->get('customer_name'));

        if ($customerName !== null) {
            $query->whereHas('customer', function (Builder $customer) use ($customerName, $nameMatch): void {
                $this->applyNamePattern($customer, $customer->qualifyColumn('nama_customer'), $customerName, $nameMatch);
            });
        }

        $brandName = $this->lookup->text($request->get('brand_name'));

        if ($brandName !== null) {
            $query->whereHas('sampleRequest.brand', function (Builder $brand) use ($brandName, $nameMatch): void {
                $this->applyNamePattern($brand, $brand->qualifyColumn('brand_name'), $brandName, $nameMatch);
            });
        }

        $salesName = $this->lookup->text($request->get('sales_name'));

        if ($salesName !== null) {
            $query->whereHas('sales', function (Builder $sales) use ($salesName, $nameMatch): void {
                $this->applyNamePattern($sales, $sales->qualifyColumn('nama'), $salesName, $nameMatch);
            });
        }

        $salesCode = $this->lookup->text($request->get('sales_code'));

        if ($salesCode !== null) {
            $query->whereHas('sales', function (Builder $sales) use ($salesCode, $nameMatch): void {
                $this->applyNamePattern($sales, $sales->qualifyColumn('code'), $salesCode, $nameMatch);
            });
        }

        foreach (['formulator_name' => 'formulator', 'operator_name' => 'operator'] as $parameter => $relation) {
            $employeeName = $this->lookup->text($request->get($parameter));

            if ($employeeName !== null) {
                $query->whereHas($relation, function (Builder $employee) use ($employeeName, $nameMatch): void {
                    $this->applyNamePattern($employee, $employee->qualifyColumn('name'), $employeeName, $nameMatch);
                });
            }
        }

        foreach (['creator_name' => 'creator', 'updater_name' => 'updater'] as $parameter => $relation) {
            $userName = $this->lookup->text($request->get($parameter));

            if ($userName !== null) {
                $query->whereHas($relation, function (Builder $user) use ($userName, $nameMatch): void {
                    $this->applyNamePattern($user, $user->qualifyColumn('name'), $userName, $nameMatch);
                });
            }
        }
    }

    private function applyNamePattern(Builder $query, string $column, string $value, string $nameMatch): void
    {
        if ($nameMatch === 'exact') {
            $query->where($column, '=', $value);

            return;
        }

        $pattern = $nameMatch === 'prefix' ? $value.'%' : '%'.$value.'%';

        $query->where($column, 'like', $pattern);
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
        User $user,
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
                'access_mode' => $this->formulaListQuery->accessMode($user),
                'allowed_statuses' => $allowedStatuses,
                'filters' => $filters,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formulaCountFilters(Request $request, string $groupBy, string $personField, string $nameMatch): array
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
            'product_name' => $this->lookup->text($request->get('product_name')),
            'brand_name' => $this->lookup->text($request->get('brand_name')),
            'customer_name' => $this->lookup->text($request->get('customer_name')),
            'sales_name' => $this->lookup->text($request->get('sales_name')),
            'sales_code' => $this->lookup->text($request->get('sales_code')),
            'formulator_name' => $this->lookup->text($request->get('formulator_name')),
            'operator_name' => $this->lookup->text($request->get('operator_name')),
            'creator_name' => $this->lookup->text($request->get('creator_name')),
            'updater_name' => $this->lookup->text($request->get('updater_name')),
            'name_match' => $nameMatch,
            'group_by' => $groupBy,
        ];
    }

    private function handleDetailSection(Request $request, User $user): Response|ResponseFactory
    {
        if (! $this->canUseDetailSection($user)) {
            return Response::error('You do not have permission to view formula details.');
        }

        $detailId = $request->get('formula_detail_id');

        if ($detailId !== null && $detailId !== '') {
            if (! is_numeric($detailId)) {
                return Response::error('A numeric formula_detail_id is required.');
            }

            $row = $this->detailQuery()->find((int) $detailId);

            if ($row === null) {
                return Response::error('Formula detail not found.');
            }

            return Response::structured([
                'data' => $this->formatDetailRow($row),
            ]);
        }

        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = $this->detailQuery();
        $this->lookup->applyLookup($query, $request, 'id');
        $this->applyDetailFilters($query, $request);

        $countBy = $this->lookup->text($request->get('count_by'));
        $countOnly = filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN);

        if ($countBy !== null && ! array_key_exists($countBy, self::DETAIL_GROUPS)) {
            return Response::error(sprintf(
                'Unsupported count_by value "%s". Available values: %s.',
                $countBy,
                implode(', ', array_keys(self::DETAIL_GROUPS))
            ));
        }

        if ($countBy !== null || $countOnly) {
            return $this->detailCountResponse($query, $request, $countBy);
        }

        $paginator = $query
            ->orderBy('id', 'asc')
            ->paginate($window['per_page'], ['*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->map(fn (Model $row) => $this->formatDetailRow($row))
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

    private function detailQuery(): Builder
    {
        return FormulaDetail::query()
            ->select([
                'id',
                'formula_id',
                'phase',
                'ingredient_master_id',
                'ingredient_inci_map_id',
                'supplier_id',
                'function_id',
                'percentage',
                'quantity_weighted',
                'note_change',
                'logged_at',
                'created_at',
                'updated_at',
            ])
            ->with([
                'formula:id,formula_no,product_name,status',
                'ingredientMaster:id,name',
                'ingredientInciMap:id,inci_name',
                'supplier:id,supplier_name',
                'ingredientFunction:id,function_name',
            ]);
    }

    private function applyDetailFilters(Builder $query, Request $request): void
    {
        $this->lookup->equal($query, $request, 'formula_id', 'formula_id');
        $this->lookup->equal($query, $request, 'ingredient_master_id', 'ingredient_master_id');
        $this->lookup->equal($query, $request, 'supplier_id', 'supplier_id');
        $this->lookup->equal($query, $request, 'function_id', 'function_id');
        $this->lookup->equal($query, $request, 'phase', 'phase');
    }

    private function detailCountResponse(Builder $query, Request $request, ?string $countBy): Response|ResponseFactory
    {
        $total = $this->aggregate->total($query);
        $limit = (int) ($request->get('count_limit') ?: 25);
        $grouped = $countBy !== null
            ? $this->aggregate->group($query, $countBy, self::DETAIL_GROUPS[$countBy], $limit)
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
     * @return array<string, mixed>
     */
    private function formatDetailRow(Model $row): array
    {
        return [
            'id' => $row->id,
            'formula_id' => $row->formula_id,
            'formula_no' => $row->formula?->formula_no,
            'formula_product_name' => $row->formula?->product_name,
            'phase' => $row->phase,
            'ingredient_master_id' => $row->ingredient_master_id,
            'ingredient_name' => $row->ingredientMaster?->name,
            'ingredient_inci_map_id' => $row->ingredient_inci_map_id,
            'inci_name' => $row->ingredientInciMap?->inci_name,
            'supplier_id' => $row->supplier_id,
            'supplier_name' => $row->supplier?->supplier_name,
            'function_id' => $row->function_id,
            'function_name' => $row->ingredientFunction?->function_name,
            'percentage' => $row->percentage,
            'quantity_weighted' => $row->quantity_weighted,
            'note_change' => $row->note_change,
            'logged_at' => $row->logged_at?->toIso8601String(),
            'created_at' => $row->created_at?->toIso8601String(),
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFormulaListRow(Formula $formula, int $number): array
    {
        return [
            'no' => $number,
            'id' => $formula->id,
            'formula_no' => $formula->formula_no,
            'is_innovation' => (bool) $formula->is_innovation,
            'sample_request_no' => $formula->sampleRequest?->no_request,
            'product_name' => $formula->product_name,
            'brand_name' => $formula->sampleRequest?->brand?->brand_name,
            'customer_name' => $formula->customer?->full_name,
            'formulator_name' => $formula->formulator?->name,
            'operator_name' => $formula->operator?->name,
            'total_percentage' => $formula->total_percentage !== null ? (float) $formula->total_percentage : null,
            'netto' => $formula->netto !== null ? (float) $formula->netto : null,
            'unit' => $formula->unit,
            'trial_no' => $formula->trial_no,
            'sequence_no' => $formula->sequence_no,
            'status' => $formula->status,
            'status_label' => $formula->status_label,
            'status_color' => $formula->status_color,
            'created_at' => $formula->created_at?->format('d/m/Y H:i'),
            'created_at_iso' => $formula->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFormulaDetail(Formula $formula, bool $includeProcedures): array
    {
        $details = $formula->details->sortBy('phase')->values();

        return [
            'id' => $formula->id,
            'formula_no' => $formula->formula_no,
            'is_innovation' => (bool) $formula->is_innovation,
            'trial_no' => $formula->trial_no,
            'sequence_no' => $formula->sequence_no,
            'trial_date' => $formula->trial_date?->format('Y-m-d'),
            'product_name' => $formula->product_name,
            'netto' => $formula->netto !== null ? (float) $formula->netto : null,
            'unit' => $formula->unit,
            'total_percentage' => $formula->total_percentage !== null ? (float) $formula->total_percentage : null,
            'total_quantity_weighted' => (float) $details->sum('quantity_weighted'),
            'status' => $formula->status,
            'status_label' => $formula->status_label,
            'status_color' => $formula->status_color,
            'notes' => $formula->notes,
            'sample_request' => $formula->sampleRequest ? [
                'id' => $formula->sampleRequest->id,
                'no_request' => $formula->sampleRequest->no_request,
                'product_name' => $formula->sampleRequest->product_name,
                'type_request' => $formula->sampleRequest->type_request,
                'status' => $formula->sampleRequest->status,
                'brand' => $formula->sampleRequest->brand ? [
                    'id' => $formula->sampleRequest->brand->id,
                    'brand_name' => $formula->sampleRequest->brand->brand_name,
                ] : null,
            ] : null,
            'customer' => $formula->customer ? [
                'id' => $formula->customer->id,
                'nama_customer' => $formula->customer->nama_customer,
                'full_name' => $formula->customer->full_name,
                'code_cust' => $formula->customer->code_cust,
            ] : null,
            'sales_company' => $formula->sales ? [
                'id' => $formula->sales->id,
                'nama' => $formula->sales->nama,
                'code' => $formula->sales->code,
            ] : null,
            'formulator' => $formula->formulator ? [
                'id' => $formula->formulator->id,
                'name' => $formula->formulator->name,
            ] : null,
            'operator' => $formula->operator ? [
                'id' => $formula->operator->id,
                'name' => $formula->operator->name,
            ] : null,
            'creator' => $formula->creator ? [
                'id' => $formula->creator->id,
                'name' => $formula->creator->name,
            ] : null,
            'updater' => $formula->updater ? [
                'id' => $formula->updater->id,
                'name' => $formula->updater->name,
            ] : null,
            'details' => $details->map(fn ($detail, int $index) => [
                'no' => $index + 1,
                'id' => $detail->id,
                'phase' => $detail->phase,
                'ingredient_master_id' => $detail->ingredient_master_id,
                'ingredient_name' => $detail->ingredientMaster?->name,
                'function_id' => $detail->function_id,
                'function_name' => $detail->function?->function_name,
                'percentage' => $detail->percentage !== null ? (float) $detail->percentage : null,
                'quantity_weighted' => $detail->quantity_weighted !== null ? (float) $detail->quantity_weighted : null,
                'note_change' => $detail->note_change,
            ])->all(),
            'procedures' => $includeProcedures ? $formula->procedures->map(fn ($procedure) => [
                'id' => $procedure->id,
                'phase' => $procedure->phase,
                'step_no' => $procedure->step_no,
                'description' => $procedure->description,
            ])->all() : null,
            'procedures_restricted' => ! $includeProcedures,
            'created_at' => $formula->created_at?->format('d/m/Y H:i'),
            'created_at_iso' => $formula->created_at?->toIso8601String(),
            'updated_at' => $formula->updated_at?->format('d/m/Y H:i'),
            'updated_at_iso' => $formula->updated_at?->toIso8601String(),
        ];
    }
}
