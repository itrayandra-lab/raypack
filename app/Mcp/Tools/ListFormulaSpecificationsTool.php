<?php

namespace App\Mcp\Tools;

use App\Mcp\Global\GlobalAccess;
use App\Mcp\Global\GlobalPagination;
use App\Mcp\Tools\Concerns\CountsRows;
use App\Models\Formula;
use App\Models\FormulaSpecification;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_formula_specifications')]
#[Description('Lists released formulas with their specification status. Requires the view formula specifications permission. Shows formulas without specifications as well.')]
#[IsReadOnly]
class ListFormulaSpecificationsTool extends Tool
{
    use CountsRows;

    public function __construct(
        private readonly GlobalAccess $access,
        private readonly GlobalPagination $pagination,
    ) {
        //
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->access->formulaSpecifications($user);
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();

        if (! $user || ! $this->access->formulaSpecifications($user)) {
            return Response::error('You do not have permission to view formula specifications.');
        }

        $search = $request->get('search');
        $search = is_string($search) ? $search : null;
        $specificationStatus = (string) ($request->get('specification_status') ?: 'all');
        $window = $this->pagination->resolve($request);

        if ($window['error'] !== null) {
            return Response::error($window['error']);
        }

        $query = Formula::query()
            ->with(['customer', 'formulator', 'operator', 'specification.packagingType'])
            ->where('status', 'release')
            ->orderByDesc('created_at');

        if ($specificationStatus !== 'all') {
            if ($specificationStatus === 'no_specification') {
                $query->whereDoesntHave('specification');
            } else {
                $query->whereHas('specification', function ($query) use ($specificationStatus) {
                    $query->whereRaw('UPPER(status) = ?', [strtoupper($specificationStatus)]);
                });
            }
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('formula_no', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('nama_customer', 'like', "%{$search}%");
                    });
            });
        }

        if ($this->countOnlyRequested($request)) {
            return $this->countOnlyResponse($query);
        }

        $paginator = $query->paginate($window['per_page'], ['t_formula.*'], 'page', $window['page']);

        return Response::structured([
            'data' => collect($paginator->items())
                ->values()
                ->map(fn (Formula $formula) => $this->formatFormula($formula))
                ->all(),
            'meta' => [
                ...$this->pagination->meta($window, [
                    'search' => $search,
                    'specification_status' => $specificationStatus,
                ]),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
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
                ->description('Searches formula number, product name, and customer name.'),
            'specification_status' => $schema->string()
                ->default('all')
                ->description('Use all, no_specification, or a specification status code such as PENDING, PROCESS, FINISH, CANCEL, or CANCELED.'),
            'count_only' => $schema->boolean()
                ->default(false)
                ->description('Return only the SQL COUNT for the current filters. No rows are scanned or returned.'),
            'page' => $schema->integer()
                ->default(1)
                ->description('Page number, starting at 1. Pages beyond the configured row window are rejected.'),
            'per_page' => $schema->integer()
                ->default(10)
                ->description('Rows per page. Capped at the configured maximum (25 by default).'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFormula(Formula $formula): array
    {
        $specification = $formula->specification;

        return [
            'formula_id' => $formula->id,
            'formula_no' => $formula->formula_no,
            'product_name' => $formula->product_name,
            'customer_name' => $formula->customer?->full_name,
            'formulator_name' => $formula->formulator?->name,
            'operator_name' => $formula->operator?->name,
            'formula_created_at' => $formula->created_at?->toIso8601String(),
            'specification' => $specification ? $this->formatSpecification($specification) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSpecification(FormulaSpecification $specification): array
    {
        return [
            'id' => $specification->id,
            'status' => $specification->status,
            'dev_rnd_date' => $specification->dev_rnd_date?->format('Y-m-d'),
            'color' => $specification->color,
            'form_types' => $specification->form_types,
            'odor' => $specification->odor,
            'homogeneity' => $specification->homogeneity,
            'packaging_type' => $specification->packagingType?->package_name,
            'ph_standard' => $specification->ph_standard,
            'ph_result' => $specification->ph_result,
            'viscosity_standard_rotor' => $specification->viscosity_standard_rotor,
            'viscosity_result_rotor' => $specification->viscosity_result_rotor,
            'revs_standard' => $specification->revs_standard,
            'revs_result' => $specification->revs_result,
            'viscosity_time_standard' => $specification->viscosity_time_standard,
            'viscosity_time_result' => $specification->viscosity_time_result,
            'angle_standard' => $specification->angle_standard,
            'angle_result' => $specification->angle_result,
            'range_standard' => $specification->range_standard,
            'range_result' => $specification->range_result,
            'density_standard' => $specification->density_standard,
            'density_result' => $specification->density_result,
            'note' => $specification->note,
            'created_at' => $specification->created_at?->toIso8601String(),
            'updated_at' => $specification->updated_at?->toIso8601String(),
        ];
    }
}
