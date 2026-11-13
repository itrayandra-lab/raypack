<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\FormulaListQuery;
use App\Mcp\Global\GlobalPagination;
use App\Models\Formula;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_formulas')]
#[Description('Lists ERP RND formulas using the same status visibility, search, and ordering as the Formula Datatable. Supports filtering by formulator_id (employee record ID from list_employees). Access is granted by the formula or Monitoring RND permission. Formula data is not filtered by company. This tool is for targeted lookups, not bulk export: per_page is capped and pagination stops after the configured row window.')]
#[IsReadOnly]
class ListFormulasTool extends Tool
{
    public function __construct(
        private readonly FormulaListQuery $formulaListQuery,
        private readonly GlobalPagination $pagination,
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

        $status = (string) ($request->get('status') ?: 'all');
        $search = $request->get('search');
        $search = is_string($search) ? $search : null;
        $formulatorId = $request->get('formulator_id');
        $formulatorId = is_numeric($formulatorId) ? (int) $formulatorId : null;
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        if (filter_var($request->get('count_only'), FILTER_VALIDATE_BOOLEAN)) {
            $total = (int) $this->formulaListQuery
                ->applyFilters($this->formulaListQuery->baseQuery($user), $status, $search, $formulatorId)
                ->reorder()
                ->count();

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
                    'access_mode' => $this->formulaListQuery->accessMode($user),
                    'allowed_statuses' => $allowedStatuses,
                    'filters' => [
                        'search' => $search,
                        'status' => $status,
                        'formulator_id' => $formulatorId,
                    ],
                ],
            ]);
        }

        $paginator = $this->formulaListQuery->paginate($user, $status, $search, $window['page'], $window['per_page'], $formulatorId);
        $counts = $window['page'] === 1 ? $this->formulaListQuery->counts($user) : null;
        $allowedStatuses = $counts['allowed_statuses'] ?? $this->formulaListQuery->allowedStatuses($user);

        $start = $paginator->firstItem() ?? 0;

        $data = collect($paginator->items())
            ->values()
            ->map(fn (Formula $formula, int $index) => $this->formatFormula($formula, $start + $index))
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
                ],
            ],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()
                ->description('Searches formula_no, product_name, and customer name. Searches containing "inovasi" or "innovation" also match innovation formulas.'),
            'status' => $schema->string()
                ->enum(['all', 'draft', 'checking', 'release', 'update'])
                ->default('all')
                ->description('Filters by formula status. Use "all" for every status the user may view.'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the SQL COUNT for the current filters. For grouped counts by formulator/status/month use count_formulas.'),
            'page' => $schema->integer()
                ->default(1)
                ->description('Page number, starting at 1. Pages beyond the configured row window are rejected; narrow the search or status filter instead.'),
            'formulator_id' => $schema->integer()
        ->description('Filter by formulator employee ID (m_employee.id, from list_employees).'),
    'per_page' => $schema->integer()
                ->default(10)
                ->description('Rows per page. Capped at the configured maximum (25 by default).'),
        ];
    }

    private function formatFormula(Formula $formula, int $number): array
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
}
